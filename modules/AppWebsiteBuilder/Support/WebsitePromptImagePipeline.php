<?php

namespace Modules\AppWebsiteBuilder\Support;

use Modules\AdminSettings\Support\OptionStore;
use Modules\AdminUser\Models\User;
use Modules\AppAIStudio\Support\AiContentStudioService;
use RuntimeException;
use Throwable;

class WebsitePromptImagePipeline
{
    /**
     * Fixed AI image count for prompt sites: 1 hero background + 1 about + 1 contact (no service images).
     */
    public const MAX_IMAGE_CREDITS_PER_SITE = 4;

    public const PARALLEL_IMAGE_BATCH = 3;

    public static function isAdminAiImagesEnabled(): bool
    {
        return (string) app(OptionStore::class)->get('ai_image_status', '1') === '1'
            && class_exists(AiContentStudioService::class);
    }

    /**
     * @param  array<string, mixed>  $content
     */
    public static function plannedImageSlotCount(array $content): int
    {
        return count(self::imageSlots($content));
    }

    /**
     * @return list<string>
     */
    public static function missingLandingImageSlotLabels(array $content): array
    {
        $missing = [];

        foreach (['logo', 'hero_background', 'about', 'contact'] as $label) {
            if (self::slotNeedsGeneration($content, $label)) {
                $missing[] = $label;
            }
        }

        return $missing;
    }

    public static function landingImageSlotsComplete(array $content): bool
    {
        if (($content['use_ai_images'] ?? false) !== true) {
            return self::missingLandingImageSlotLabels($content) === [];
        }

        if (($content['images_source'] ?? '') !== 'ai') {
            return false;
        }

        return self::missingLandingImageSlotLabels($content) === [];
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    public static function stripPromptStockPlaceholderImages(array $content): array
    {
        if (WebsiteLandingAssets::isPromptStockPlaceholderImageUrl((string) ($content['hero_image_url'] ?? ''))) {
            unset($content['hero_image_url']);
        }

        $sections = is_array($content['sections'] ?? null) ? $content['sections'] : [];

        foreach ($sections as $index => $section) {
            if (! is_array($section)) {
                continue;
            }

            if (WebsiteLandingAssets::isPromptStockPlaceholderImageUrl((string) ($section['image_url'] ?? ''))) {
                unset($section['image_url']);
            }

            $sections[$index] = $section;
        }

        $content['sections'] = $sections;

        if (($content['images_source'] ?? '') !== 'ai') {
            unset($content['images_source'], $content['ai_images_generated']);
        }

        return $content;
    }

    /**
     * @param  array<string, mixed>  $content
     * @return list<array{label: string, prompt: string, ratio: string, style: string, apply: callable(string): void}>
     */
    protected static function imageSlots(array &$content): array
    {
        $userPrompt = trim((string) ($content['user_prompt'] ?? ''));
        $heroQuery = (string) ($content['hero_image_query'] ?? 'hero');
        $logoQuery = trim((string) ($content['site_logo_query'] ?? ''));
        if ($logoQuery === '') {
            $logoQuery = trim((string) ($content['site_name'] ?? ''));
            $logoQuery = $logoQuery !== '' ? $logoQuery.' brand emblem' : 'business brand emblem';
        }
        $brandHex = WebsiteLandingAssets::sanitizeHexPublic(
            (string) ($content['brand_primary'] ?? ''),
            '#5b4dff',
        );

        $sections = is_array($content['sections'] ?? null) ? $content['sections'] : [];
        $aboutQuery = 'about us';
        $contactQuery = 'contact location';

        foreach ($sections as $section) {
            if (! is_array($section)) {
                continue;
            }

            $type = strtolower((string) ($section['type'] ?? ''));
            if ($type === 'about') {
                $aboutQuery = (string) ($section['image_query'] ?? $aboutQuery);
            }
            if ($type === 'contact') {
                $contactQuery = (string) ($section['image_query'] ?? $contactQuery);
            }
        }

        /** @var list<array{label: string, prompt: string, ratio: string, style: string, credit_metadata?: array<string, mixed>, apply: callable(string): void}> $slots */
        return [
            [
                'label' => 'logo',
                'prompt' => self::logoSlotPrompt($userPrompt, $logoQuery, $brandHex),
                'ratio' => '1:1',
                'style' => 'product',
                'credit_metadata' => ['website_logo_image' => true],
                'apply' => static function (string $url) use (&$content): void {
                    $content['site_logo_url'] = $url;
                },
            ],
            [
                'label' => 'hero_background',
                'prompt' => self::slotPrompt($userPrompt, $heroQuery, __('One wide cinematic hero photograph: a single environment or mood, not a cast poster. If people appear, at most 2–3 adults in modest attire, faces sharp and fully in frame.')),
                'ratio' => '16:9',
                'style' => 'editorial',
                'apply' => static function (string $url) use (&$content): void {
                    $content['hero_image_url'] = $url;
                },
            ],
            [
                'label' => 'about',
                'prompt' => self::slotPrompt($userPrompt, $aboutQuery, __('One about-us photograph: a single team, office, or workspace scene — not a group poster or face grid.')),
                'ratio' => '16:9',
                'style' => 'editorial',
                'apply' => static function (string $url) use (&$content): void {
                    $sections = is_array($content['sections'] ?? null) ? $content['sections'] : [];
                    foreach ($sections as $index => $section) {
                        if (! is_array($section) || strtolower((string) ($section['type'] ?? '')) !== 'about') {
                            continue;
                        }
                        $section['image_url'] = $url;
                        $sections[$index] = $section;
                        break;
                    }
                    $content['sections'] = $sections;
                },
            ],
            [
                'label' => 'contact',
                'prompt' => self::slotPrompt(
                    $userPrompt,
                    $contactQuery,
                    __('One contact-section photograph: a single welcoming lobby, storefront, or desk scene — distinct from hero and about.'),
                ),
                'ratio' => '16:9',
                'style' => 'editorial',
                'apply' => static function (string $url) use (&$content): void {
                    $sections = is_array($content['sections'] ?? null) ? $content['sections'] : [];
                    foreach ($sections as $index => $section) {
                        if (! is_array($section) || strtolower((string) ($section['type'] ?? '')) !== 'contact') {
                            continue;
                        }
                        $section['image_url'] = $url;
                        $sections[$index] = $section;
                        break;
                    }
                    $content['sections'] = $sections;
                },
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    /**
     * Landing slots the AI edit flow marked for regeneration (hero / about / contact).
     *
     * @param  array<string, mixed>  $imageActions
     */
    public static function plannedEditImageSlotCount(array $imageActions): int
    {
        $count = 0;

        if (! empty($imageActions['regenerate_hero'])) {
            $count++;
        }

        if (! empty($imageActions['regenerate_about'])) {
            $count++;
        }

        if (! empty($imageActions['regenerate_contact'])) {
            $count++;
        }

        if (! empty($imageActions['regenerate_logo'])) {
            $count++;
        }

        return max(0, $count);
    }

    /**
     * @return array{action_key: string, feature: string, metadata: array<string, mixed>}
     */
    public static function websiteImageCreditContext(?int $websiteSiteId, bool $forAiEdit = false): array
    {
        return [
            'action_key' => $forAiEdit ? 'website_builder_ai_edit_image' : 'website_builder_ai_image',
            'feature' => $forAiEdit ? 'website-builder.ai-edit.image' : 'website-builder.image',
            'metadata' => array_filter([
                'site_id' => $websiteSiteId,
                'context' => $forAiEdit ? 'ai-edit' : 'create',
            ], static fn ($value) => $value !== null && $value !== ''),
        ];
    }

    public static function generateForContent(User $owner, array $content, ?int $websiteSiteId = null, bool $forAiEdit = false): array
    {
        if (! self::isAdminAiImagesEnabled()) {
            return $content;
        }

        $userPrompt = trim((string) ($content['user_prompt'] ?? ''));
        if ($userPrompt === '') {
            return $content;
        }

        if (function_exists('set_time_limit')) {
            @set_time_limit(600);
        }

        /** @var AiContentStudioService $studio */
        $studio = app(AiContentStudioService::class);

        $creditContext = self::websiteImageCreditContext($websiteSiteId, $forAiEdit);

        if (($content['use_ai_images'] ?? false) === true && ($content['images_source'] ?? '') !== 'ai') {
            $content = self::stripPromptStockPlaceholderImages($content);
        }

        $slots = self::imageSlots($content);

        $slots = array_values(array_filter(
            $slots,
            static fn (array $slot): bool => self::slotNeedsGeneration($content, (string) ($slot['label'] ?? '')),
        ));

        if ($slots === []) {
            if (($content['use_ai_images'] ?? false) === true && ($content['images_source'] ?? '') !== 'ai') {
                throw new RuntimeException(__('AI landing images were skipped because placeholder stock URLs were present. Try Retry AI images.'));
            }

            return $content;
        }

        $totalSlots = count($slots);

        /** @var array<string, true> $usedKeys */
        $usedKeys = [];
        $generated = 0;

        foreach (array_chunk($slots, self::PARALLEL_IMAGE_BATCH) as $batch) {
            $batchSpecs = [];
            foreach ($batch as $slot) {
                $batchSpecs[] = [
                    'prompt' => $slot['prompt'],
                    'style' => $slot['style'],
                    'ratio' => $slot['ratio'],
                    'credit_context' => self::creditContextForSlot($creditContext, $slot),
                ];
            }

            try {
                $urls = $studio->generateOwnedImagesParallel(
                    $owner,
                    $batchSpecs,
                    function () use (&$generated): void {
                        $generated++;
                    },
                    $creditContext,
                );
            } catch (Throwable) {
                $urls = [];
                foreach ($batch as $slot) {
                    $urls[] = self::generateUniqueUrl(
                        $studio,
                        $owner,
                        $slot['prompt'],
                        $slot['style'],
                        $slot['ratio'],
                        $slot['label'],
                        $usedKeys,
                        self::creditContextForSlot($creditContext, $slot),
                    );
                    $generated++;
                }
            }

            foreach ($batch as $index => $slot) {
                $url = trim((string) ($urls[$index] ?? ''));
                if ($url === '') {
                    try {
                        $url = self::generateUniqueUrl(
                            $studio,
                            $owner,
                            $slot['prompt'],
                            $slot['style'],
                            $slot['ratio'],
                            (string) ($slot['label'] ?? 'slot'),
                            $usedKeys,
                            self::creditContextForSlot($creditContext, $slot),
                        );
                    } catch (Throwable) {
                        continue;
                    }
                }

                $url = self::ensureUrlIsUnique(
                    $studio,
                    $owner,
                    $url,
                    $slot,
                    $usedKeys,
                    self::creditContextForSlot($creditContext, $slot),
                );

                ($slot['apply'])($url);
            }
        }

        $missing = self::missingLandingImageSlotLabels($content);
        if ($missing !== [] && ! $forAiEdit) {
            throw new RuntimeException(__('AI landing images incomplete: :slots', [
                'slots' => implode(', ', $missing),
            ]));
        }

        $content['images_source'] = 'ai';
        $content['ai_images_generated'] = max($generated, $totalSlots);
        $content['use_ai_images'] = true;

        $content = self::ensureAllLandingImagesUnique($content, $owner, $studio, $slots, $creditContext);

        return WebsiteLandingAssets::clearHeroSectionFeatureImage($content);
    }

    /**
     * @param  array<string, true>  $usedKeys
     */
    /**
     * @param  array{action_key: string, feature: string, metadata: array<string, mixed>}  $creditContext
     */
    protected static function ensureUrlIsUnique(
        AiContentStudioService $studio,
        User $owner,
        string $url,
        array $slot,
        array &$usedKeys,
        array $creditContext,
    ): string {
        $key = WebsiteLandingAssets::normalizePhotoKeyPublic($url);

        if ($key !== '' && ! isset($usedKeys[$key])) {
            $usedKeys[$key] = true;

            return $url;
        }

        return self::generateUniqueUrl(
            $studio,
            $owner,
            $slot['prompt'],
            $slot['style'],
            $slot['ratio'],
            (string) ($slot['label'] ?? 'slot'),
            $usedKeys,
            $creditContext,
        );
    }

    /**
     * @param  array<string, true>  $usedKeys
     * @param  array{action_key: string, feature: string, metadata: array<string, mixed>}  $creditContext
     */
    protected static function generateUniqueUrl(
        AiContentStudioService $studio,
        User $owner,
        string $prompt,
        string $style,
        string $ratio,
        string $slotLabel,
        array &$usedKeys,
        array $creditContext,
    ): string {
        $attemptPrompt = $prompt;

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $url = self::generateUrl($studio, $owner, $attemptPrompt, $style, $ratio, $creditContext);
            $key = WebsiteLandingAssets::normalizePhotoKeyPublic($url);

            if ($key !== '' && ! isset($usedKeys[$key])) {
                $usedKeys[$key] = true;

                return $url;
            }

            $attemptPrompt = $prompt.' '.__('Unique variation for :slot.', ['slot' => $slotLabel]).' '.__('Attempt').' '.($attempt + 2);
        }

        throw new RuntimeException(__('Could not generate a unique image for slot :slot.', ['slot' => $slotLabel]));
    }

    /**
     * @param  list<array{label: string, prompt: string, ratio: string, style: string, apply: callable(string): void}>  $slots
     * @param  array{action_key: string, feature: string, metadata: array<string, mixed>}  $creditContext
     */
    protected static function ensureAllLandingImagesUnique(
        array $content,
        User $owner,
        AiContentStudioService $studio,
        array $slots,
        array $creditContext,
    ): array {
        $slotsByLabel = [];
        foreach ($slots as $slot) {
            $label = (string) ($slot['label'] ?? '');
            if ($label !== '') {
                $slotsByLabel[$label] = $slot;
            }
        }

        for ($round = 0; $round < 6; $round++) {
            $duplicateLabel = self::findDuplicateLandingSlotLabel($content);
            if ($duplicateLabel === null) {
                return $content;
            }

            $slot = $slotsByLabel[$duplicateLabel] ?? null;
            if ($slot === null) {
                return $content;
            }

            $usedKeys = self::collectLandingPhotoKeys($content);
            $prompt = (string) ($slot['prompt'] ?? '');
            $slotCredit = self::creditContextForSlot($creditContext, $slot);

            if (($slot['label'] ?? '') === 'logo') {
                $prompt .= ' '.self::logoImageGuardrails();
            } else {
                $prompt .= ' '.self::landingImageGuardrails();
                $prompt .= ' '.__('Mandatory: unique composition — must not match any other landing photo on this page.');
            }

            try {
                $url = self::generateUniqueUrl(
                    $studio,
                    $owner,
                    $prompt,
                    (string) ($slot['style'] ?? 'lifestyle'),
                    (string) ($slot['ratio'] ?? '16:9'),
                    (string) ($slot['label'] ?? 'slot').'-repair-'.($round + 1),
                    $usedKeys,
                    $slotCredit,
                );
                ($slot['apply'])($url);
            } catch (Throwable) {
                break;
            }
        }

        if (self::findDuplicateLandingSlotLabel($content) !== null) {
            $content['ai_images_warning'] = __('One or more landing images are still similar; regenerate images for this site if needed.');
        }

        return $content;
    }

    /**
     * @param  array<string, mixed>  $content
     */
    protected static function findDuplicateLandingSlotLabel(array $content): ?string
    {
        /** @var array<string, true> $seen */
        $seen = [];

        foreach (self::landingImageSlotEntries($content) as $entry) {
            $url = trim((string) ($entry['url'] ?? ''));
            if ($url === '') {
                continue;
            }

            $key = WebsiteLandingAssets::normalizePhotoKeyPublic($url);
            if ($key === '') {
                continue;
            }

            if (isset($seen[$key])) {
                return (string) ($entry['label'] ?? '');
            }

            $seen[$key] = true;
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, true>
     */
    protected static function collectLandingPhotoKeys(array $content): array
    {
        /** @var array<string, true> $used */
        $used = [];

        foreach (self::landingImageSlotEntries($content) as $entry) {
            $url = trim((string) ($entry['url'] ?? ''));
            if ($url === '') {
                continue;
            }

            $key = WebsiteLandingAssets::normalizePhotoKeyPublic($url);
            if ($key !== '') {
                $used[$key] = true;
            }
        }

        return $used;
    }

    /**
     * @param  array<string, mixed>  $content
     * @return list<array{label: string, url: string}>
     */
    /**
     * @param  array<string, mixed>  $content
     */
    protected static function slotNeedsGeneration(array $content, string $label): bool
    {
        if ($label === 'logo' && ! empty($content['site_logo_declined'])) {
            return false;
        }

        if (WebsiteMultiPage::usesMultiPage($content)) {
            $pageBySlot = [
                'about' => WebsiteWizardPagePlan::PAGE_ABOUT,
                'contact' => WebsiteWizardPagePlan::PAGE_CONTACT,
            ];

            if (isset($pageBySlot[$label])
                && ! in_array($pageBySlot[$label], WebsiteMultiPage::activeSubpageSlugs($content), true)) {
                return false;
            }
        }

        $requiresAi = ($content['use_ai_images'] ?? false) === true
            && ($content['images_source'] ?? '') !== 'ai';

        $url = match ($label) {
            'logo' => trim((string) ($content['site_logo_url'] ?? '')),
            'hero_background' => trim((string) ($content['hero_image_url'] ?? '')),
            'about' => self::sectionImageUrl($content, 'about'),
            'contact' => self::sectionImageUrl($content, 'contact'),
            default => '',
        };

        if ($url === '') {
            return true;
        }

        if ($requiresAi && WebsiteLandingAssets::isPromptStockPlaceholderImageUrl($url)) {
            return true;
        }

        return match ($label) {
            'logo' => ! filled($content['site_logo_url'] ?? null),
            'hero_background' => ! filled($content['hero_image_url'] ?? null),
            'about' => self::sectionImageUrl($content, 'about') === '',
            'contact' => self::sectionImageUrl($content, 'contact') === '',
            default => true,
        };
    }

    /**
     * @param  array<string, mixed>  $content
     */
    protected static function sectionImageUrl(array $content, string $type): string
    {
        $sections = is_array($content['sections'] ?? null) ? $content['sections'] : [];

        foreach ($sections as $section) {
            if (! is_array($section) || strtolower((string) ($section['type'] ?? '')) !== $type) {
                continue;
            }

            return trim((string) ($section['image_url'] ?? ''));
        }

        $pages = is_array($content['pages'] ?? null) ? $content['pages'] : [];
        if (isset($pages[$type]) && is_array($pages[$type])) {
            return trim((string) ($pages[$type]['image_url'] ?? ''));
        }

        return '';
    }

    /**
     * @param  array<string, mixed>  $content
     * @return list<array{label: string, url: string}>
     */
    protected static function landingImageSlotEntries(array $content): array
    {
        /** @var list<array{label: string, url: string}> $entries */
        $entries = [];

        $siteLogo = trim((string) ($content['site_logo_url'] ?? ''));
        if ($siteLogo !== '') {
            $entries[] = ['label' => 'logo', 'url' => $siteLogo];
        }

        $heroBackground = trim((string) ($content['hero_image_url'] ?? ''));
        if ($heroBackground !== '') {
            $entries[] = ['label' => 'hero_background', 'url' => $heroBackground];
        }

        $sections = is_array($content['sections'] ?? null) ? $content['sections'] : [];
        foreach ($sections as $section) {
            if (! is_array($section)) {
                continue;
            }

            $type = strtolower((string) ($section['type'] ?? ''));
            if ($type === 'about' && filled($section['image_url'] ?? null)) {
                $entries[] = ['label' => 'about', 'url' => (string) $section['image_url']];
            }

            if ($type === 'contact' && filled($section['image_url'] ?? null)) {
                $entries[] = ['label' => 'contact', 'url' => (string) $section['image_url']];
            }
        }

        return $entries;
    }

    protected static function landingImageGuardrails(): string
    {
        return implode(' ', [
            __('MUST be exactly one full-frame photograph — one continuous camera shot, one scene, one moment.'),
            __('NEVER output a collage, grid, montage, mood board, contact sheet, triptych, split panels, comic layout, movie poster with many faces, or picture-in-picture.'),
            __('NEVER include rows of small thumbnails, tiny side images, blurry miniatures, or nested photos inside the frame.'),
            __('Professional, family-safe, workplace-appropriate (PG): no nudity, sexual or suggestive content, fetishwear, gore, or shocking imagery.'),
            __('People must wear modest everyday or business-casual clothing; natural neutral poses; faces and hands anatomically correct and in sharp focus.'),
            __('No readable text, logos, watermarks, UI mockups, buttons, or branded movie/comic characters — interpret themes as original generic scenes only.'),
            __('Photorealistic, high clarity, even lighting, clean background; avoid chaotic crowding of many subjects.'),
            __('Subject must match the owner brief and image_query (industry, products, setting). No unrelated food, restaurant, or random stock scenes unless the brief explicitly asks for them.'),
        ]);
    }

    /**
     * @param  array{action_key: string, feature: string, metadata: array<string, mixed>}  $base
     * @param  array{credit_metadata?: array<string, mixed>, label?: string}  $slot
     * @return array{action_key: string, feature: string, metadata: array<string, mixed>}
     */
    protected static function creditContextForSlot(array $base, array $slot): array
    {
        $meta = is_array($base['metadata'] ?? null) ? $base['metadata'] : [];
        $extra = is_array($slot['credit_metadata'] ?? null) ? $slot['credit_metadata'] : [];

        return array_merge($base, [
            'metadata' => array_merge($meta, $extra, array_filter([
                'slot' => (string) ($slot['label'] ?? ''),
            ])),
        ]);
    }

    protected static function logoImageGuardrails(): string
    {
        return implode(' ', [
            __('Square site header logo mark: one simple centered emblem or icon only — plain white or transparent background, no colored frame or box around the icon.'),
            __('Flat or softly dimensional vector-style brand symbol — not a photograph, not a collage.'),
            __('No readable letters, words, typography, watermarks, or UI.'),
            __('Family-safe, professional, must match the business industry in the brief.'),
        ]);
    }

    protected static function logoSlotPrompt(string $userPrompt, string $logoQuery, string $brandHex): string
    {
        $brief = trim($userPrompt);
        if ($brief !== '') {
            $brief .= ' '.__('Create a unique brand emblem for this business — not a photo scene.');
        }

        $parts = array_filter([
            $brief,
            trim($logoQuery),
            __('Brand accent color feel: :color', ['color' => $brandHex]),
            self::logoImageGuardrails(),
        ]);

        return implode('. ', $parts);
    }

    protected static function slotPrompt(string $userPrompt, string $imageQuery, ?string $hint = null): string
    {
        $brief = trim($userPrompt);
        if ($brief !== '') {
            $brief .= ' '.__('Render as one original scene inspired by this brief — not a fan poster or character lineup.');
        }

        $parts = array_filter([
            $brief,
            trim($imageQuery),
            $hint,
            self::landingImageGuardrails(),
        ]);

        return implode('. ', $parts);
    }

    /**
     * @param  array{action_key: string, feature: string, metadata: array<string, mixed>}  $creditContext
     */
    public static function generateWizardLogo(User $owner, string $siteName, string $logoPrompt): string
    {
        $siteName = trim($siteName);
        $logoPrompt = trim($logoPrompt);
        $query = $logoPrompt !== '' ? $logoPrompt : ($siteName !== '' ? $siteName.' brand emblem' : 'business brand emblem');

        $brief = $siteName !== '' ? 'Business name: '.$siteName.'. '.$logoPrompt : $logoPrompt;
        $prompt = self::logoSlotPrompt($brief, $query, '#5b4dff');

        $creditContext = self::websiteImageCreditContext(null);
        $creditContext['metadata']['website_logo_image'] = true;
        $creditContext['metadata']['slot'] = 'logo';
        $creditContext['metadata']['context'] = 'wizard';

        /** @var AiContentStudioService $studio */
        $studio = app(AiContentStudioService::class);

        return self::generateUrl($studio, $owner, $prompt, 'product', '1:1', $creditContext);
    }

    protected static function generateUrl(
        AiContentStudioService $studio,
        User $owner,
        string $prompt,
        string $style,
        string $ratio,
        array $creditContext = [],
    ): string {
        try {
            $result = $studio->generateOwnedImage($owner, $prompt, $style, $ratio, $creditContext);

            $url = trim((string) ($result['url'] ?? ''));
            if ($url === '') {
                throw new RuntimeException(__('AI image was saved but has no public URL.'));
            }

            return $url;
        } catch (Throwable $exception) {
            throw new RuntimeException(
                __('Website image generation failed: :message', ['message' => $exception->getMessage()]),
                0,
                $exception
            );
        }
    }
}