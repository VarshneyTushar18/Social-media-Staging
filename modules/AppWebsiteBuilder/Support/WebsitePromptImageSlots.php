<?php

namespace Modules\AppWebsiteBuilder\Support;

/**
 * Landing image slot definitions (legacy + structure-driven).
 */
final class WebsitePromptImageSlots
{
    /** @var list<string> */
  public const LEGACY_LABELS = ['logo', 'hero_background', 'about', 'contact'];

    /**
     * @param  array<string, mixed>  $content
     * @return list<array<string, mixed>>
     */
    public static function resolveSlotsForGeneration(array &$content): array
    {
        $content = WebsitePromptImageBudget::prepareGenerationPlan($content);

        if (WebsitePromptImageBudget::usesLegacyFourSlotMode($content)) {
            return self::legacyImageSlots($content);
        }

        $byId = [];
        foreach (self::structureCandidateSlots($content) as $slot) {
            $id = (string) ($slot['id'] ?? '');
            if ($id !== '') {
                $byId[$id] = $slot;
            }
        }

        $slots = [];
        foreach (WebsitePromptImageBudget::selectedSlotIds($content) as $slotId) {
            if (isset($byId[$slotId])) {
                $slots[] = $byId[$slotId];
            }
        }

        return $slots;
    }

    /**
     * @param  array<string, mixed>  $content
     */
    public static function slotNeedsGeneration(array $content, string $slotId): bool
    {
        $slotId = trim($slotId);

        if ($slotId === 'logo') {
            if (! empty($content['site_logo_declined'])) {
                return false;
            }

            $url = trim((string) ($content['site_logo_url'] ?? ''));

            return $url === ''
                || self::requiresAiRegeneration($content, $url);
        }

        if ($slotId === 'hero_background') {
            $url = trim((string) ($content['hero_image_url'] ?? ''));

            return $url === ''
                || self::requiresAiRegeneration($content, $url);
        }

        if ($slotId === 'about' || $slotId === 'contact') {
            $url = WebsiteStructuredLandingImages::resolveTypeImageUrl($content, $slotId);

            return $url === ''
                || self::requiresAiRegeneration($content, $url);
        }

        if (str_starts_with($slotId, 'section:')) {
            $url = WebsiteStructuredLandingImages::imageUrlForStructureSlot($content, substr($slotId, strlen('section:')));

            return $url === ''
                || self::requiresAiRegeneration($content, $url);
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $content
     * @return list<array<string, mixed>>
     */
    public static function structureCandidateSlots(array &$content): array
    {
        $userPrompt = trim((string) ($content['user_prompt'] ?? ''));
        $brandHex = WebsiteLandingAssets::sanitizeHexPublic(
            (string) ($content['brand_primary'] ?? ''),
            '#5b4dff',
        );

        /** @var list<array<string, mixed>> $slots */
        $slots = [];

        if (empty($content['site_logo_declined']) && trim((string) ($content['site_logo_url'] ?? '')) === '') {
            $logoQuery = trim((string) ($content['site_logo_query'] ?? ''));
            if ($logoQuery === '') {
                $logoQuery = trim((string) ($content['site_name'] ?? ''));
                $logoQuery = $logoQuery !== '' ? $logoQuery.' brand emblem' : 'business brand emblem';
            }

            $slots[] = [
                'id' => 'logo',
                'label' => 'logo',
                'priority' => 15,
                'prompt' => WebsitePromptImagePipeline::logoSlotPrompt($userPrompt, $logoQuery, $brandHex),
                'ratio' => '1:1',
                'style' => 'product',
                'credit_metadata' => ['website_logo_image' => true],
                'apply' => static function (string $url) use (&$content): void {
                    $content['site_logo_url'] = $url;
                },
            ];
        }

        $structured = is_array($content['structured_sections'] ?? null) ? $content['structured_sections'] : [];
        $planPages = is_array(data_get($content, 'structure_plan.pages')) ? $content['structure_plan']['pages'] : [];
        $pageOrder = self::pageOrder($content, $planPages);

        foreach ($pageOrder as $pageIndex => $pageSlug) {
            $sections = is_array($structured[$pageSlug] ?? null) ? $structured[$pageSlug] : [];
            $seenPrimary = false;

            foreach ($sections as $section) {
                if (! is_array($section)) {
                    continue;
                }

                $type = strtolower((string) ($section['type'] ?? ''));
                $structureSlot = trim((string) ($section['structure_slot'] ?? ''));

                if ($structureSlot === '') {
                    $order = (int) ($section['order'] ?? 1);
                    $structureSlot = WebsiteSectionContentSchemas::sectionSlotKey($pageSlug, $type, $order);
                }

                if (! self::isImageCapableType($type, $pageSlug)) {
                    continue;
                }

                if ($pageSlug === WebsiteWizardPagePlan::PAGE_HOME && $type === 'hero') {
                    $heroQuery = (string) ($content['hero_image_query'] ?? $section['image_query'] ?? 'hero');
                    $slots[] = [
                        'id' => 'hero_background',
                        'label' => 'hero_background',
                        'priority' => 10,
                        'prompt' => WebsitePromptImagePipeline::slotPrompt(
                            $userPrompt,
                            $heroQuery,
                            __('One wide cinematic hero photograph: a single environment or mood, not a cast poster. If people appear, at most 2–3 adults in modest attire, faces sharp and fully in frame.'),
                        ),
                        'ratio' => '16:9',
                        'style' => 'editorial',
                        'structure_slot' => $structureSlot,
                        'apply' => static function (string $url) use (&$content): void {
                            $content['hero_image_url'] = $url;
                        },
                    ];

                    continue;
                }

                $isPrimary = ! $seenPrimary;
                if ($isPrimary) {
                    $seenPrimary = true;
                }

                $slotId = 'section:'.$structureSlot;
                $priority = self::priorityForSection($pageSlug, $type, $pageIndex, $isPrimary);

                if (self::hasSlotId($slots, $slotId)) {
                    continue;
                }

                $imageQuery = trim((string) ($section['image_query'] ?? $type));
                $slots[] = [
                    'id' => $slotId,
                    'label' => $slotId,
                    'priority' => $priority,
                    'prompt' => WebsitePromptImagePipeline::slotPrompt(
                        $userPrompt,
                        $imageQuery,
                        self::hintForType($type),
                    ),
                    'ratio' => '16:9',
                    'style' => 'editorial',
                    'structure_slot' => $structureSlot,
                    'section_type' => $type,
                    'page_slug' => $pageSlug,
                    'apply' => static function (string $url) use (&$content, $structureSlot, $type, $pageSlug): void {
                        WebsiteStructuredLandingImages::applyImageForSectionSlot(
                            $content,
                            $structureSlot,
                            $type,
                            $pageSlug,
                            $url,
                        );
                    },
                ];
            }
        }

        return $slots;
    }

    /**
     * @param  array<string, mixed>  $content
     * @param  list<array<string, mixed>>  $planPages
     * @return list<string>
     */
    protected static function pageOrder(array $content, array $planPages): array
    {
        if (is_array($content['requested_pages'] ?? null) && $content['requested_pages'] !== []) {
            return array_values(array_map('strval', $content['requested_pages']));
        }

        $order = [];
        foreach ($planPages as $page) {
            if (! is_array($page)) {
                continue;
            }

            $slug = trim((string) ($page['slug'] ?? ''));
            if ($slug !== '') {
                $order[] = $slug;
            }
        }

        if ($order === []) {
            $structured = is_array($content['structured_sections'] ?? null) ? $content['structured_sections'] : [];

            return array_keys($structured);
        }

        return $order;
    }

    protected static function priorityForSection(string $pageSlug, string $type, int $pageIndex, bool $isPrimary): int
    {
        if ($pageSlug === WebsiteWizardPagePlan::PAGE_HOME && $type === 'about') {
            return 20;
        }

        if ($pageSlug === WebsiteWizardPagePlan::PAGE_HOME && $type === 'contact') {
            return 25;
        }

        if ($pageSlug === WebsiteWizardPagePlan::PAGE_ABOUT && $type === 'about') {
            return 30;
        }

        if ($pageSlug === WebsiteWizardPagePlan::PAGE_CONTACT && in_array($type, ['contact', 'form'], true)) {
            return 35;
        }

        if ($pageSlug === WebsiteWizardPagePlan::PAGE_SERVICES && $type === 'services') {
            return 40;
        }

        if ($isPrimary) {
            return 50 + ($pageIndex * 5);
        }

        return 200 + ($pageIndex * 10);
    }

    protected static function isImageCapableType(string $type, string $pageSlug): bool
    {
        if (in_array($type, ['hero', 'about', 'contact', 'services', 'highlights', 'mission_vision'], true)) {
            return true;
        }

        return $type === 'form' && $pageSlug === WebsiteWizardPagePlan::PAGE_CONTACT;
    }

    protected static function hintForType(string $type): ?string
    {
        return match ($type) {
            'about' => __('One about-us photograph: a single team, office, or workspace scene — not a group poster or face grid.'),
            'contact', 'form' => __('One contact-section photograph: a single welcoming lobby, storefront, or desk scene — distinct from hero and about.'),
            'services' => __('One services photograph: a single clear scene representing the business offering.'),
            default => null,
        };
    }

    /**
     * @param  list<array<string, mixed>>  $slots
     */
    protected static function hasSlotId(array $slots, string $slotId): bool
    {
        foreach ($slots as $slot) {
            if ((string) ($slot['id'] ?? '') === $slotId) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $content
     * @return list<array<string, mixed>>
     */
    protected static function legacyImageSlots(array &$content): array
    {
        return WebsitePromptImagePipeline::legacyImageSlots($content);
    }

    protected static function requiresAiRegeneration(array $content, string $url): bool
    {
        if (($content['use_ai_images'] ?? false) !== true) {
            return false;
        }

        if (($content['images_source'] ?? '') === 'ai') {
            return false;
        }

        return WebsiteLandingAssets::isPromptStockPlaceholderImageUrl($url);
    }
}