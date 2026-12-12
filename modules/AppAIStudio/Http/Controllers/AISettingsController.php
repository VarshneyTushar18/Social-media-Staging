<?php

namespace Modules\AppAIStudio\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Modules\AppAIStudio\Models\AIStudioUserSetting;
use Modules\AppAIStudio\Models\AIStudioWorkspaceSetting;
use Modules\AppTeams\Support\TeamWorkspaceAccess;

class AISettingsController extends Controller
{
    public function index(Request $request): View
    {
        [$user, $team, $planOwner] = $this->context();

        $workspaceRecord = AIStudioWorkspaceSetting::query()
            ->ownedBy((int) $planOwner->id)
            ->forTeam($team?->id)
            ->first();

        $userRecord = AIStudioUserSetting::query()->forUser((int) $user->id)->first();

        $defaults = $this->defaults($user);
        $workspaceSettings = array_replace($defaults, (array) ($workspaceRecord?->settings ?? []));
        $userSettings = array_replace($defaults, (array) ($userRecord?->settings ?? []));

        return view('appaistudio::settings.index', [
            'defaults' => $defaults,
            'userSettings' => $userSettings,
            'workspaceSettings' => $workspaceSettings,
            'canManageWorkspace' => (int) ($team?->owner_user_id ?: $user->id) === (int) $user->id,
            'team' => $team,
            'platformOptions' => $this->platformOptions($user),
            'toneOptions' => $this->toneOptions(),
            'imageStyleOptions' => $this->imageStyleOptions(),
            'imageRatioOptions' => $this->imageRatioOptions(),
            'videoFormatOptions' => $this->videoFormatOptions(),
            'videoDurationOptions' => $this->videoDurationOptions(),
        ]);
    }

    public function updateUser(Request $request): RedirectResponse
    {
        [$user] = $this->context();

        $validated = $this->validatePayload($request);

        AIStudioUserSetting::query()->updateOrCreate(
            ['user_id' => $user->id],
            ['settings' => $validated]
        );

        return back()->with('status', __('Your AI settings were updated successfully.'));
    }

    public function updateWorkspace(Request $request): RedirectResponse
    {
        [$user, $team, $planOwner] = $this->context();

        abort_unless((int) ($team?->owner_user_id ?: $user->id) === (int) $user->id, 403);

        $validated = $this->validatePayload($request, workspace: true);

        AIStudioWorkspaceSetting::query()->updateOrCreate(
            [
                'owner_user_id' => (int) $planOwner->id,
                'team_id' => $team?->id,
            ],
            ['settings' => $validated]
        );

        return back()->with('status', __('Workspace AI settings were updated successfully.'));
    }

    protected function validatePayload(Request $request, bool $workspace = false): array
    {
        $languageCodes = collect(world_languages())->pluck('code')->map(fn ($code) => (string) $code)->all();

        $platformKeys = collect($this->platformOptions(auth()->user()))->pluck('key')->map(fn ($key) => (string) $key)->all();
        $optionValues = fn (array $options) => collect($options)->pluck('value')->map(fn ($value) => (string) $value)->all();

        $validated = $request->validateWithBag($workspace ? 'workspace' : 'default', [
            'default_language' => ['nullable', 'string', 'max:12', Rule::in($languageCodes)],
            'default_tone' => ['nullable', 'string', 'max:40', Rule::in($optionValues($this->toneOptions()))],
            'default_caption_platforms' => ['nullable', 'array', 'max:50'],
            'default_caption_platforms.*' => ['string', 'max:50', Rule::in($platformKeys)],
            'image_style' => ['nullable', 'string', 'max:40', Rule::in($optionValues($this->imageStyleOptions()))],
            'image_ratio' => ['nullable', 'string', 'max:20', Rule::in($optionValues($this->imageRatioOptions()))],
            'video_format' => ['nullable', 'string', 'max:40', Rule::in($optionValues($this->videoFormatOptions()))],
            'video_duration' => ['nullable', 'integer', Rule::in([4, 8, 12])],
            'review_language' => ['nullable', 'string', 'max:12', Rule::in($languageCodes)],
            'planner_days' => ['nullable', 'integer', 'min:3', 'max:31'],
            'brand_name' => $workspace ? ['nullable', 'string', 'max:160'] : ['nullable'],
            'brand_description' => $workspace ? ['nullable', 'string', 'max:2000'] : ['nullable'],
            'brand_voice' => $workspace ? ['nullable', 'string', 'max:5000'] : ['nullable'],
            'target_audience' => $workspace ? ['nullable', 'string', 'max:2000'] : ['nullable'],
            'brand_keywords' => $workspace ? ['nullable', 'string', 'max:1200'] : ['nullable'],
            'banned_words' => $workspace ? ['nullable', 'string', 'max:1000'] : ['nullable'],
            'preferred_cta_style' => $workspace ? ['nullable', 'string', 'max:120'] : ['nullable'],
            'writing_examples' => $workspace ? ['nullable', 'string', 'max:5000'] : ['nullable'],
        ], [
            'default_language.in' => __('Choose a language from the list.'),
            'review_language.in' => __('Choose a language from the list.'),
            'default_tone.in' => __('Choose a tone from the list.'),
            'default_caption_platforms.max' => __('Choose 50 platforms or fewer.'),
            'default_caption_platforms.*.in' => __('Choose platforms from the list.'),
            'image_style.in' => __('Choose an image style from the list.'),
            'image_ratio.in' => __('Choose an image ratio from the list.'),
            'video_format.in' => __('Choose a video format from the list.'),
            'video_duration.in' => __('Choose a video duration from the list.'),
            'planner_days.integer' => __('Planner days must be a whole number.'),
            'planner_days.min' => __('Planner days must be at least 3.'),
            'planner_days.max' => __('Planner days must be 31 or fewer.'),
            'brand_name.max' => __('Brand name must be 160 characters or fewer.'),
            'brand_description.max' => __('Brand description must be 2000 characters or fewer.'),
            'brand_voice.max' => __('Voice principles must be 5000 characters or fewer.'),
            'target_audience.max' => __('Target audience must be 2000 characters or fewer.'),
            'brand_keywords.max' => __('Preferred words must be 1200 characters or fewer.'),
            'banned_words.max' => __('Banned words must be 1000 characters or fewer.'),
            'preferred_cta_style.max' => __('CTA style must be 120 characters or fewer.'),
            'writing_examples.max' => __('Writing examples must be 5000 characters or fewer.'),
        ]);

        $validated['default_caption_platforms'] = collect((array) ($validated['default_caption_platforms'] ?? []))
            ->map(fn ($value) => trim((string) $value))
            ->filter()
            ->values()
            ->all();

        return array_replace($this->defaults(auth()->user()), $validated);
    }

    protected function defaults($user): array
    {
        $defaultLanguage = (string) ($user?->locale ?: app()->getLocale() ?: 'en');

        return [
            'default_language' => $defaultLanguage,
            'default_tone' => 'professional',
            'default_caption_platforms' => [],
            'image_style' => 'product',
            'image_ratio' => '1:1',
            'video_format' => 'vertical-short',
            'video_duration' => 8,
            'review_language' => $defaultLanguage,
            'planner_days' => 14,
            'brand_name' => '',
            'brand_description' => '',
            'brand_voice' => '',
            'target_audience' => '',
            'brand_keywords' => '',
            'banned_words' => '',
            'preferred_cta_style' => '',
            'writing_examples' => '',
        ];
    }

    protected function toneOptions(): array
    {
        return [
            ['value' => 'professional', 'label' => __('Professional')],
            ['value' => 'friendly', 'label' => __('Friendly')],
            ['value' => 'sales', 'label' => __('Sales')],
            ['value' => 'educational', 'label' => __('Educational')],
            ['value' => 'bold', 'label' => __('Bold')],
            ['value' => 'casual', 'label' => __('Casual')],
        ];
    }

    protected function imageStyleOptions(): array
    {
        return [
            ['value' => 'product', 'label' => __('Product')],
            ['value' => 'lifestyle', 'label' => __('Lifestyle')],
            ['value' => 'editorial', 'label' => __('Editorial')],
            ['value' => 'minimal', 'label' => __('Minimal')],
            ['value' => 'cinematic', 'label' => __('Cinematic')],
            ['value' => 'social_marketing', 'label' => __('Social marketing')],
        ];
    }

    protected function imageRatioOptions(): array
    {
        return [
            ['value' => '1:1', 'label' => '1:1'],
            ['value' => '4:5', 'label' => '4:5'],
            ['value' => '16:9', 'label' => '16:9'],
            ['value' => '9:16', 'label' => '9:16'],
        ];
    }

    protected function videoFormatOptions(): array
    {
        return [
            ['value' => 'vertical-short', 'label' => __('Vertical Short')],
            ['value' => 'landscape', 'label' => __('Landscape')],
            ['value' => 'square', 'label' => __('Square')],
        ];
    }

    protected function videoDurationOptions(): array
    {
        return [
            ['value' => 4, 'label' => __('4 seconds')],
            ['value' => 8, 'label' => __('8 seconds')],
            ['value' => 12, 'label' => __('12 seconds')],
        ];
    }

    protected function platformOptions($user): array
    {
        $providerRegistry = collect(channel_provider_cards())->keyBy('key');
        $capabilityOptions = collect(publishable_channel_capability_keys($user))
            ->map(function (string $capabilityKey) use ($providerRegistry) {
                $capability = channel_capability($capabilityKey);
                $providerKey = strtolower((string) ($capability['provider_key'] ?? ''));

                if ($providerKey === '') {
                    return null;
                }

                $card = $providerRegistry->get($providerKey);

                return [
                    'key' => $providerKey,
                    'label' => (string) ($card['label'] ?? $card['name'] ?? str($providerKey)->headline()),
                ];
            })
            ->filter(fn ($item) => filled($item['key'] ?? null))
            ->unique('key');

        $connectedOptions = TeamWorkspaceAccess::accessibleAccountsQuery($user)
            ->where('is_active', true)
            ->get()
            ->map(function ($account) use ($providerRegistry) {
                $providerKey = strtolower((string) ($account->provider_key ?: ''));
                $card = $providerRegistry->get($providerKey);

                return [
                    'key' => $providerKey,
                    'label' => (string) ($card['label'] ?? $card['name'] ?? str($providerKey)->headline()),
                ];
            })
            ->filter(fn ($item) => filled($item['key'] ?? null))
            ->unique('key');

        return $capabilityOptions
            ->merge($connectedOptions)
            ->unique('key')
            ->sortBy('label')
            ->values()
            ->all();
    }

    protected function context(): array
    {
        $user = auth()->user();
        $team = TeamWorkspaceAccess::activeTeam($user);
        $planOwner = $team?->owner ?: $user;

        abort_unless(TeamWorkspaceAccess::teamHasModule($team, 'publishing'), 404);
        abort_unless(! $planOwner?->plan || $planOwner->hasPlanFeature('ai_studio'), 404);

        return [$user, $team, $planOwner];
    }
}
