<?php

namespace Modules\AppBulkPosts\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Modules\AppBulkPosts\Jobs\ProcessBulkPostBatchJob;
use Modules\AppBulkPosts\Support\BulkPostCsvService;
use Modules\AppChannels\Models\SocialAccount;
use Modules\AppPublishing\Models\PublishingCampaign;
use Modules\AppPublishing\Models\PublishingLabel;
use Modules\AppTeams\Support\TeamWorkspaceAccess;

#[Title('Bulk Post')]
class BulkPostsIndex extends Component
{
    use WithFileUploads;

    /** @var array<int, string> */
    public array $account_ids = [];

    /** @var array<int, string> */
    public array $label_ids = [];

    public mixed $csv_file = null;

    public string $campaign_id = '';

    public int|string $interval_minutes = 60;

    protected BulkPostCsvService $csvService;

    public function boot(BulkPostCsvService $csvService): void
    {
        $this->csvService = $csvService;
    }

    public function mount(): void
    {
        abort_unless($this->bulkPostsEnabled(), 404);
    }

    public function save(): mixed
    {
        abort_unless($this->bulkPostsEnabled(), 404);

        if (is_string($this->interval_minutes)) {
            $this->interval_minutes = trim($this->interval_minutes);
        }

        $this->campaign_id = trim($this->campaign_id);

        $validated = $this->validate([
            'csv_file' => ['required', 'file', 'extensions:csv,txt', 'mimes:csv,txt', 'max:10240'],
            'interval_minutes' => ['nullable', 'integer', 'min:1', 'max:43200'],
            'account_ids' => ['required', 'array', 'min:1', 'max:200'],
            'account_ids.*' => ['integer', 'min:1', 'distinct'],
            'campaign_id' => ['nullable', 'integer', 'min:1'],
            'label_ids' => ['nullable', 'array', 'max:100'],
            'label_ids.*' => ['integer', 'min:1', 'distinct'],
        ], [
            'csv_file.required' => __('Choose a CSV file to import.'),
            'csv_file.file' => __('Upload a valid CSV file.'),
            'csv_file.extensions' => __('The file must be a .csv file.'),
            'csv_file.mimes' => __('The file must be a .csv file.'),
            'csv_file.max' => __('The CSV file must be 10 MB or smaller.'),
            'interval_minutes.integer' => __('Interval must be a whole number of minutes.'),
            'interval_minutes.min' => __('Interval must be at least 1 minute.'),
            'interval_minutes.max' => __('Interval must be 43200 minutes (30 days) or less.'),
            'account_ids.required' => __('Select at least one channel.'),
            'account_ids.min' => __('Select at least one channel.'),
            'account_ids.max' => __('Select 200 channels or fewer.'),
            'account_ids.*.integer' => __('Select channels from the list.'),
            'account_ids.*.min' => __('Select channels from the list.'),
            'campaign_id.integer' => __('Choose a campaign from the list.'),
            'campaign_id.min' => __('Choose a campaign from the list.'),
            'label_ids.max' => __('Select 100 labels or fewer.'),
            'label_ids.*.integer' => __('Select labels from the list.'),
            'label_ids.*.min' => __('Select labels from the list.'),
        ]);

        $workspaceOwnerUserId = $this->workspaceOwnerUserId();
        $campaignId = filled($validated['campaign_id'] ?? null)
            ? PublishingCampaign::query()->ownedBy($workspaceOwnerUserId)->find((int) $validated['campaign_id'])?->id
            : null;
        $labelIds = PublishingLabel::query()
            ->ownedBy($workspaceOwnerUserId)
            ->whereIn('id', collect((array) ($validated['label_ids'] ?? []))->map(fn ($id) => (int) $id)->filter()->all())
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        $accountIds = $this->publishableAccountsQuery()
            ->whereIn('id', collect((array) $validated['account_ids'])->map(fn ($id) => (int) $id)->all())
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        if ($accountIds === []) {
            $this->addError('account_ids', __('Select at least one channel you can publish to.'));

            return null;
        }

        if (filled($validated['campaign_id'] ?? null) && ! $campaignId) {
            $this->addError('campaign_id', __('Choose a campaign from the list.'));

            return null;
        }

        $batch = $this->csvService->import($validated['csv_file'], auth()->user(), [
            'account_ids' => $accountIds,
            'interval_minutes' => (int) ($validated['interval_minutes'] ?? 60),
            'campaign_id' => $campaignId,
            'label_ids' => $labelIds,
        ]);

        ProcessBulkPostBatchJob::dispatchSync($batch->id);
        $batch->refresh();
        TeamWorkspaceAccess::bumpPublishingCalendarCache(auth()->user());

        return redirect()
            ->route('portal.publishing.calendar')
            ->with('status', $batch->importStatusMessage());
    }

    public function render(): View
    {
        abort_unless($this->bulkPostsEnabled(), 404);

        $user = auth()->user();
        $accountQuery = $this->publishableAccountsQuery();
        $workspaceOwnerUserId = $this->workspaceOwnerUserId();
        $channelProviderRegistry = collect(channel_provider_cards())->keyBy('key');
        $accounts = (clone $accountQuery)
            ->orderBy('display_name')
            ->get(['id', 'display_name', 'username', 'provider_key', 'capability_key', 'category', 'avatar_url']);

        $bulkChannelOptions = $accounts
            ->map(function ($account) use ($channelProviderRegistry) {
                $provider = $channelProviderRegistry->get((string) $account->provider_key, []);
                $providerLabel = (string) data_get($provider, 'label', str($account->provider_key)->headline());
                $providerTone = publishing_provider_tone((string) $account->provider_key);

                return [
                    'key' => (string) $account->id,
                    'label' => (string) ($account->display_name ?: ($account->username ? '@'.$account->username : strtoupper($account->provider_key))),
                    'subtitle' => channel_picker_subtitle(
                        $providerLabel,
                        (string) ($account->category ?? ''),
                        (string) ($account->capability_key ?? '')
                    ),
                    'avatarUrl' => (string) ($account->avatar_url ?? ''),
                    'providerKey' => (string) $account->provider_key,
                    'providerLabel' => $providerLabel,
                    'providerIcon' => (string) data_get($provider, 'icon', ''),
                    'providerColor' => (string) data_get($provider, 'color', ''),
                    'providerToneSurface' => (string) ($providerTone['surface'] ?? ''),
                    'providerToneText' => (string) ($providerTone['text'] ?? ''),
                ];
            })
            ->values()
            ->all();

        $bulkChannelNetworks = $channelProviderRegistry
            ->only($accounts->pluck('provider_key')->filter()->unique()->values()->all())
            ->map(function ($provider) {
                $providerKey = (string) ($provider['key'] ?? '');
                $providerTone = publishing_provider_tone($providerKey);

                return [
                    'key' => $providerKey,
                    'label' => (string) ($provider['label'] ?? ''),
                    'icon' => (string) ($provider['icon'] ?? ''),
                    'color' => (string) ($provider['color'] ?? ''),
                    'toneSurface' => (string) ($providerTone['surface'] ?? ''),
                    'toneText' => (string) ($providerTone['text'] ?? ''),
                ];
            })
            ->filter(fn ($provider) => $provider['key'] !== '' && $provider['label'] !== '')
            ->values()
            ->all();

        return view('appbulkposts::livewire.index', [
            'bulkChannelOptions' => $bulkChannelOptions,
            'bulkChannelNetworks' => $bulkChannelNetworks,
            'campaigns' => PublishingCampaign::query()
                ->ownedBy($workspaceOwnerUserId)
                ->orderBy('name')
                ->get(['id', 'name', 'status']),
            'labels' => PublishingLabel::query()
                ->ownedBy($workspaceOwnerUserId)
                ->orderBy('name')
                ->get(['id', 'name']),
        ])->layout(theme_view('layouts.app', 'app'), [
            'title' => __('Bulk Post'),
        ]);
    }

    protected function workspaceOwnerUserId(): int
    {
        return TeamWorkspaceAccess::workspaceOwnerUserId(auth()->user());
    }

    protected function bulkPostsEnabled(): bool
    {
        $user = auth()->user();
        $team = TeamWorkspaceAccess::activeTeam($user);
        $planOwner = $team?->owner ?: $user;

        if (! TeamWorkspaceAccess::teamHasModule($team, 'bulk_posts')) {
            return false;
        }

        if (! TeamWorkspaceAccess::hasPermission($user, 'bulk_posts.view', $team)) {
            return false;
        }

        return ! $planOwner?->plan || $planOwner->hasPlanFeature('bulk_posts');
    }

    protected function publishableAccountsQuery()
    {
        $publishableCapabilityKeys = publishable_channel_capability_keys(auth()->user());

        return TeamWorkspaceAccess::accessibleAccountsQuery(auth()->user())
            ->where(function ($query) use ($publishableCapabilityKeys): void {
                $query->whereIn('capability_key', $publishableCapabilityKeys)
                    ->orWhere(function ($fallbackQuery) use ($publishableCapabilityKeys): void {
                        $fallbackQuery->whereNull('capability_key')
                            ->whereIn('provider_key', $publishableCapabilityKeys);
                    });
            });
    }
}
