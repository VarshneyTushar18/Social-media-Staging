<?php

namespace App\Livewire\Portal;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Modules\AdminUser\Models\User;
use Modules\AppAgencyOnboarding\Support\AgencyWorkspaceDashboard;
use Modules\AppCredits\Models\CreditRequest;
use Modules\AppCredits\Support\CreditBillingUser;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Workspace dashboard')]
class Dashboard extends Component
{
    public int $dashboardRenderPass = 0;

    public bool $portalWorkspacePollEnabled = false;

    public bool $memberCreditPollEnabled = false;

    public bool $ownerAgencyPollEnabled = false;

    public string $memberCreditSyncTokenCache = '';

    public string $ownerAgencySyncTokenCache = '';

    public function mount(): void
    {
        $portalFlashKeys = [
            'credit_request_sent',
            'credit_request_reviewed',
            'agency_member_removed',
            'portal_activity_cleared',
        ];

        if (session()->hasAny($portalFlashKeys)) {
            $this->dashboardRenderPass++;
            session()->forget($portalFlashKeys);
            session()->pull('status');
        }

        $user = auth()->user();
        if (! $user instanceof User) {
            return;
        }

        if (AgencyWorkspaceDashboard::usesOwnerLayout($user) && Schema::hasTable('credit_requests')) {
            $this->ownerAgencyPollEnabled = true;
            $this->ownerAgencySyncTokenCache = $this->ownerAgencySyncToken($user);
            $this->portalWorkspacePollEnabled = true;
        } elseif (CreditBillingUser::isWorkspaceMember($user)) {
            $this->memberCreditPollEnabled = true;
            $this->memberCreditSyncTokenCache = $this->memberCreditSyncToken($user);
            $this->portalWorkspacePollEnabled = true;
        }
    }

    public function syncPortalDashboard(): void
    {
        if ($this->ownerAgencyPollEnabled) {
            $this->syncOwnerAgencyWorkspace();
        }

        if ($this->memberCreditPollEnabled) {
            $this->syncMemberPortalCredits();
        }
    }

    public function syncOwnerAgencyWorkspace(): void
    {
        $user = auth()->user();
        if (! $user instanceof User || ! $this->ownerAgencyPollEnabled) {
            return;
        }

        $previousToken = $this->ownerAgencySyncTokenCache;
        $newToken = $this->ownerAgencySyncToken($user);

        if ($newToken === $previousToken) {
            return;
        }

        if ($previousToken !== '') {
            $this->handleOwnerAgencySyncChange($user, $previousToken, $newToken);
        }

        $this->ownerAgencySyncTokenCache = $newToken;
        $this->dashboardRenderPass++;
    }

    public function syncMemberPortalCredits(): void
    {
        $user = auth()->user();
        if (! $user instanceof User || ! $this->memberCreditPollEnabled) {
            return;
        }

        $previousToken = $this->memberCreditSyncTokenCache;
        $newToken = $this->memberCreditSyncToken($user);

        if ($newToken === $previousToken) {
            return;
        }

        if ($previousToken !== '') {
            $this->handleMemberCreditSyncChange($user, $previousToken, $newToken);
        }

        $this->memberCreditSyncTokenCache = $newToken;
        $this->dashboardRenderPass++;
    }

    #[On('portal-dashboard-refresh')]
    public function refreshDashboard(): void
    {
        $this->dashboardRenderPass++;
    }
    /**
     * @param  array<int, string>  $itemIds
     */
    public function saveLayout(array $itemIds): void
    {
        $payload = Validator::make([
            'item_ids' => $itemIds,
        ], [
            'item_ids' => ['required', 'array', 'max:100'],
            'item_ids.*' => ['string', 'max:150'],
        ])->validate();

        save_user_dashboard_layout(auth()->user(), $payload['item_ids']);
    }

    public function render(): View
    {
        $dashboardItems = $this->arrangeDashboardItems(
            user_dashboard_items(auth()->user(), 'main', 'workspace')
        );

        return view(theme_view('livewire.portal.dashboard', 'app'), [
            'welcomeItems' => user_dashboard_items(auth()->user(), 'welcome', 'workspace'),
            'dashboardItems' => $dashboardItems,
        ])->layout(theme_view('layouts.app', 'app'), [
            'title' => __('Workspace dashboard'),
        ]);
    }

    /**
     * Keep the portal landing order focused even when a user has an older saved layout.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function arrangeDashboardItems(array $items): array
    {
        $user = auth()->user();

        if (AgencyWorkspaceDashboard::usesOwnerLayout($user)) {
            $allowed = [
                'app-files.storage-summary-compact',
                'admin-user.activity-summary-compact',
            ];

            $items = array_values(array_filter(
                $items,
                fn (array $item): bool => in_array($item['id'] ?? '', $allowed, true)
            ));
        } elseif ($user !== null && ! AgencyWorkspaceDashboard::usesOwnerLayout($user)) {
            $allowed = [
                'app-files.storage-summary',
                'admin-user.activity-summary',
            ];

            $items = array_values(array_filter(
                $items,
                fn (array $item): bool => in_array($item['id'] ?? '', $allowed, true)
            ));
        }

        $priority = [
            'app-files.storage-summary' => 0,
            'app-files.storage-summary-compact' => 0,
            'admin-user.activity-summary' => 1,
            'admin-user.activity-summary-compact' => 1,
        ];

        return collect($items)
            ->values()
            ->map(fn (array $item, int $index): array => array_merge($item, [
                '__dashboard_index' => $index,
            ]))
            ->sort(function (array $a, array $b) use ($priority): int {
                $rankA = $priority[$a['id'] ?? ''] ?? 100;
                $rankB = $priority[$b['id'] ?? ''] ?? 100;

                if ($rankA === $rankB) {
                    return ($a['__dashboard_index'] ?? 0) <=> ($b['__dashboard_index'] ?? 0);
                }

                return $rankA <=> $rankB;
            })
            ->map(function (array $item) use ($user): array {
                unset($item['__dashboard_index']);

                if ($user !== null && ! AgencyWorkspaceDashboard::usesOwnerLayout($user)) {
                    $item['width'] = match ($item['id'] ?? '') {
                        'app-files.storage-summary' => 'wide',
                        'admin-user.activity-summary' => 'compact',
                        default => $item['width'] ?? 'half',
                    };
                }

                return $item;
            })
            ->values()
            ->all();
    }

    protected function memberCreditSyncToken(User $user): string
    {
        $summary = function_exists('credit_workspace_summary')
            ? credit_workspace_summary($user)
            : ['unlimited' => true, 'remaining' => 0];

        $pendingId = 0;
        if (Schema::hasTable('credit_requests')) {
            $pendingId = (int) CreditRequest::query()
                ->where('requester_user_id', $user->id)
                ->where('status', CreditRequest::STATUS_PENDING)
                ->orderByDesc('id')
                ->value('id');
        }

        return sprintf(
            'u:%d;r:%d;p:%d',
            ($summary['unlimited'] ?? false) ? 1 : 0,
            (int) ($summary['remaining'] ?? 0),
            $pendingId,
        );
    }

    protected function syncTokenPendingId(string $token): int
    {
        if (preg_match('/p:(\d+)/', $token, $matches) !== 1) {
            return 0;
        }

        return (int) ($matches[1] ?? 0);
    }

    protected function handleMemberCreditSyncChange(User $user, string $previousToken, string $newToken): void
    {
        $previousPendingId = $this->syncTokenPendingId($previousToken);
        $newPendingId = $this->syncTokenPendingId($newToken);

        if ($previousPendingId > 0 && $newPendingId === 0 && Schema::hasTable('credit_requests')) {
            $request = CreditRequest::query()
                ->where('requester_user_id', $user->id)
                ->whereKey($previousPendingId)
                ->first();

            if ($request?->status === CreditRequest::STATUS_APPROVED) {
                $this->dispatch('app-toast', type: 'success', message: __('Your credit request was approved.'));
            } elseif ($request?->status === CreditRequest::STATUS_REJECTED) {
                $this->dispatch('app-toast', type: 'warning', message: __('Your credit request was declined.'));
            }
        }

        $summary = function_exists('credit_workspace_summary')
            ? credit_workspace_summary($user)
            : ['unlimited' => true, 'remaining' => 0];
        $remaining = (int) ($summary['remaining'] ?? 0);
        $unlimited = (bool) ($summary['unlimited'] ?? false);
        $remainingLabel = $unlimited
            ? (string) __('Unlimited')
            : number_format($remaining);
        $sidebarCreditsLabel = $unlimited
            ? (string) __('Unlimited')
            : (string) __(':credits credits left', ['credits' => number_format($remaining)]);

        $this->dispatch(
            'member-portal-credits-synced',
            remainingLabel: $remainingLabel,
            sidebarCreditsLabel: $sidebarCreditsLabel,
            remaining: $remaining,
            unlimited: $unlimited,
        );
    }

    protected function ownerAgencySyncToken(User $owner): string
    {
        if (! Schema::hasTable('credit_requests')) {
            return 'n:0';
        }

        $pending = CreditRequest::query()
            ->where('workspace_owner_user_id', (int) $owner->id)
            ->where('status', CreditRequest::STATUS_PENDING)
            ->orderBy('id')
            ->get(['id', 'requester_user_id', 'amount']);

        if ($pending->isEmpty()) {
            return 'n:0';
        }

        $signature = $pending
            ->map(fn (CreditRequest $request): string => implode(':', [
                (int) $request->id,
                (int) $request->requester_user_id,
                (int) $request->amount,
            ]))
            ->implode(',');

        return 'n:'.$pending->count().';'.$signature;
    }

    protected function ownerTokenPendingCount(string $token): int
    {
        if (preg_match('/^n:(\d+)/', $token, $matches) !== 1) {
            return 0;
        }

        return (int) ($matches[1] ?? 0);
    }

    protected function handleOwnerAgencySyncChange(User $owner, string $previousToken, string $newToken): void
    {
        $previousCount = $this->ownerTokenPendingCount($previousToken);
        $newCount = $this->ownerTokenPendingCount($newToken);

        if ($newCount <= $previousCount || ! Schema::hasTable('credit_requests')) {
            return;
        }

        $request = CreditRequest::query()
            ->where('workspace_owner_user_id', (int) $owner->id)
            ->where('status', CreditRequest::STATUS_PENDING)
            ->with('requester')
            ->orderByDesc('id')
            ->first();

        if ($request === null) {
            return;
        }

        $memberName = (string) ($request->requester?->name ?: $request->requester?->username ?: __('Member'));

        $this->dispatch('app-toast', type: 'success', message: __(':member requested :amount credits.', [
            'member' => $memberName,
            'amount' => number_format((int) $request->amount),
        ]));
    }
}
