<?php

namespace Modules\AppWebsiteBuilder\Support;

/**
 * Keeps AI landing image URLs aligned across structure-driven generated_content trees.
 */
final class WebsiteStructuredLandingImages
{
    /** @var list<string> */
    public const LANDING_SLOT_LABELS = ['logo', 'hero_background', 'about', 'contact'];

    /**
     * Snapshot current landing image URLs from any stored location (pre-assembly).
     *
     * @param  array<string, mixed>  $content
     * @return array{logo?: string, hero_background?: string, about?: string, contact?: string}
     */
    public static function extractLandingUrls(array $content): array
    {
        $urls = [];

        $logo = trim((string) ($content['site_logo_url'] ?? ''));
        if ($logo !== '') {
            $urls['logo'] = $logo;
        }

        $hero = trim((string) ($content['hero_image_url'] ?? ''));
        if ($hero !== '') {
            $urls['hero_background'] = $hero;
        }

        $about = self::resolveTypeImageUrl($content, 'about');
        if ($about !== '') {
            $urls['about'] = $about;
        }

        $contact = self::resolveTypeImageUrl($content, 'contact');
        if ($contact !== '') {
            $urls['contact'] = $contact;
        }

        return $urls;
    }

    /**
     * @param  array<string, mixed>  $content
     * @param  array{logo?: string, hero_background?: string, about?: string, contact?: string}  $urls
     * @return array<string, mixed>
     */
    public static function applyLandingUrls(array $content, array $urls): array
    {
        if (! self::isStructureDrivenContent($content)) {
            return self::applyLandingUrlsLegacyShapes($content, $urls);
        }

        if (isset($urls['logo'])) {
            $content['site_logo_url'] = $urls['logo'];
        }

        if (isset($urls['hero_background'])) {
            $content['hero_image_url'] = $urls['hero_background'];
        }

        if (isset($urls['about'])) {
            $content = self::applyTypeImageUrl($content, 'about', $urls['about']);
        }

        if (isset($urls['contact'])) {
            $content = self::applyTypeImageUrl($content, 'contact', $urls['contact']);
        }

        return $content;
    }

    /**
     * Propagate landing URLs present on the payload into every relevant store.
     *
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    public static function synchronize(array $content): array
    {
        $urls = self::extractLandingUrls($content);

        if (self::isStructureDrivenContent($content)) {
            return self::applyStructureChromeUrls($content, $urls);
        }

        return self::applyLandingUrls($content, $urls);
    }

    /**
     * Propagate logo + hero only — keep per-slot section images from AI generation.
     *
     * @param  array{logo?: string, hero_background?: string, about?: string, contact?: string}  $urls
     * @return array<string, mixed>
     */
    public static function applyStructureChromeUrls(array $content, array $urls): array
    {
        if (isset($urls['logo'])) {
            $content['site_logo_url'] = $urls['logo'];
        }

        if (isset($urls['hero_background'])) {
            $content['hero_image_url'] = $urls['hero_background'];
        }

        return $content;
    }

    /**
     * Preserve AI image URLs keyed by structure_slot before assembly reshapes section trees.
     *
     * @return array<string, string>
     */
    public static function collectStructureSlotImageUrls(array $content): array
    {
        /** @var array<string, string> $map */
        $map = [];

        $remember = static function (array $section) use (&$map): void {
            $slot = trim((string) ($section['structure_slot'] ?? ''));
            if ($slot === '') {
                return;
            }

            $url = trim((string) ($section['image_url'] ?? ''));
            if ($url !== '') {
                $map[$slot] = $url;
            }
        };

        $structured = is_array($content['structured_sections'] ?? null) ? $content['structured_sections'] : [];
        foreach ($structured as $sections) {
            if (! is_array($sections)) {
                continue;
            }

            foreach ($sections as $section) {
                if (is_array($section)) {
                    $remember($section);
                }
            }
        }

        $slots = is_array($content['completed_section_slots'] ?? null) ? $content['completed_section_slots'] : [];
        foreach ($slots as $section) {
            if (is_array($section)) {
                $remember($section);
            }
        }

        $flat = is_array($content['sections'] ?? null) ? $content['sections'] : [];
        foreach ($flat as $section) {
            if (is_array($section)) {
                $remember($section);
            }
        }

        return $map;
    }

    /**
     * @param  array<string, mixed>  $section
     * @param  array<string, string>  $slotImageUrls
     * @return array<string, mixed>
     */
    public static function attachSlotImageUrl(array $section, array $slotImageUrls, ?string $slot = null): array
    {
        $slot = $slot ?? trim((string) ($section['structure_slot'] ?? ''));
        if ($slot === '' || ! isset($slotImageUrls[$slot])) {
            return $section;
        }

        $section['image_url'] = $slotImageUrls[$slot];

        return $section;
    }

    /**
     * Clear only the landing slots being retried (preserves successful images).
     *
     * @param  array<string, mixed>  $content
     * @param  list<string>  $slotLabels
     * @return array<string, mixed>
     */
    public static function clearLandingUrlsForSlots(array $content, array $slotLabels): array
    {
        $slotLabels = array_values(array_unique(array_filter(
            array_map(static fn ($label) => trim((string) $label), $slotLabels),
            static fn (string $label): bool => WebsitePromptImageBudget::isTrackableSlotId($label),
        )));

        if ($slotLabels === []) {
            return $content;
        }

        if (in_array('logo', $slotLabels, true)) {
            unset($content['site_logo_url']);
        }

        if (in_array('hero_background', $slotLabels, true)) {
            unset($content['hero_image_url']);
            $content = self::clearHeroFeatureImages($content);
        }

        if (in_array('about', $slotLabels, true)) {
            $content = self::clearTypeImageUrl($content, 'about');
        }

        if (in_array('contact', $slotLabels, true)) {
            $content = self::clearTypeImageUrl($content, 'contact');
        }

        foreach ($slotLabels as $slotId) {
            if (! str_starts_with($slotId, 'section:')) {
                continue;
            }

            $content = self::clearStructureSlotUrl($content, substr($slotId, strlen('section:')));
        }

        return $content;
    }

    /**
     * @param  array<string, mixed>  $content
     */
    public static function imageUrlForStructureSlot(array $content, string $structureSlot): string
    {
        $structureSlot = trim($structureSlot);

        if ($structureSlot === '') {
            return '';
        }

        foreach (self::sectionsListSources($content) as $sections) {
            foreach ($sections as $section) {
                if (! is_array($section)) {
                    continue;
                }

                if ((string) ($section['structure_slot'] ?? '') !== $structureSlot) {
                    continue;
                }

                $url = trim((string) ($section['image_url'] ?? ''));

                if ($url !== '') {
                    return $url;
                }
            }
        }

        $slots = is_array($content['completed_section_slots'] ?? null) ? $content['completed_section_slots'] : [];
        if (isset($slots[$structureSlot]) && is_array($slots[$structureSlot])) {
            return trim((string) ($slots[$structureSlot]['image_url'] ?? ''));
        }

        return '';
    }

    /**
     * @param  array<string, mixed>  $content
     */
    public static function applyImageForSectionSlot(
        array &$content,
        string $structureSlot,
        string $type,
        string $pageSlug,
        string $url,
    ): void {
        $url = trim($url);

        if ($url === '') {
            return;
        }

        $content = self::applyToStructureSlot($content, $structureSlot, $url);

        $type = strtolower(trim($type));
        if (in_array($type, ['about', 'contact'], true)) {
            $content = self::applyTypeImageUrl($content, $type, $url);
        }

        if ($type === 'hero' && $pageSlug === WebsiteWizardPagePlan::PAGE_HOME) {
            $content['hero_image_url'] = $url;
        }
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    protected static function applyToStructureSlot(array $content, string $structureSlot, string $url): array
    {
        $structured = is_array($content['structured_sections'] ?? null) ? $content['structured_sections'] : [];

        foreach ($structured as $pageKey => $sections) {
            if (! is_array($sections)) {
                continue;
            }

            foreach ($sections as $index => $section) {
                if (! is_array($section)) {
                    continue;
                }

                if ((string) ($section['structure_slot'] ?? '') !== $structureSlot) {
                    continue;
                }

                $section['image_url'] = $url;
                $sections[$index] = $section;
                $structured[$pageKey] = $sections;
            }
        }

        $content['structured_sections'] = $structured;

        $slots = is_array($content['completed_section_slots'] ?? null) ? $content['completed_section_slots'] : [];
        if (isset($slots[$structureSlot]) && is_array($slots[$structureSlot])) {
            $slots[$structureSlot]['image_url'] = $url;
            $content['completed_section_slots'] = $slots;
        }

        if (isset($structured[WebsiteWizardPagePlan::PAGE_HOME])) {
            $content['sections'] = $structured[WebsiteWizardPagePlan::PAGE_HOME];
        }

        return $content;
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    protected static function clearStructureSlotUrl(array $content, string $structureSlot): array
    {
        $content = self::applyToStructureSlot($content, $structureSlot, '');
        $structured = is_array($content['structured_sections'] ?? null) ? $content['structured_sections'] : [];

        foreach ($structured as $pageKey => $sections) {
            if (! is_array($sections)) {
                continue;
            }

            foreach ($sections as $index => $section) {
                if (! is_array($section)) {
                    continue;
                }

                if ((string) ($section['structure_slot'] ?? '') !== $structureSlot) {
                    continue;
                }

                unset($section['image_url'], $section['image_url_secondary']);
                $sections[$index] = $section;
                $structured[$pageKey] = $sections;
            }
        }

        $content['structured_sections'] = $structured;

        $slots = is_array($content['completed_section_slots'] ?? null) ? $content['completed_section_slots'] : [];
        if (isset($slots[$structureSlot]) && is_array($slots[$structureSlot])) {
            unset($slots[$structureSlot]['image_url'], $slots[$structureSlot]['image_url_secondary']);
            $content['completed_section_slots'] = $slots;
        }

        return $content;
    }

    /**
     * @param  array<string, mixed>  $content
     */
    public static function resolveTypeImageUrl(array $content, string $type): string
    {
        $type = strtolower(trim($type));

        foreach (self::sectionsListSources($content) as $sections) {
            foreach ($sections as $section) {
                if (! is_array($section)) {
                    continue;
                }

                if (strtolower((string) ($section['type'] ?? '')) !== $type) {
                    continue;
                }

                $url = trim((string) ($section['image_url'] ?? ''));

                if ($url !== '') {
                    return $url;
                }
            }
        }

        $pages = is_array($content['pages'] ?? null) ? $content['pages'] : [];
        if (isset($pages[$type]) && is_array($pages[$type])) {
            $url = trim((string) ($pages[$type]['image_url'] ?? ''));

            if ($url !== '') {
                return $url;
            }
        }

        if ($type === 'contact' && isset($pages[WebsiteWizardPagePlan::PAGE_CONTACT]) && is_array($pages[WebsiteWizardPagePlan::PAGE_CONTACT])) {
            $url = trim((string) ($pages[WebsiteWizardPagePlan::PAGE_CONTACT]['image_url'] ?? ''));

            if ($url !== '') {
                return $url;
            }
        }

        $slots = is_array($content['completed_section_slots'] ?? null) ? $content['completed_section_slots'] : [];
        foreach ($slots as $section) {
            if (! is_array($section)) {
                continue;
            }

            if (strtolower((string) ($section['type'] ?? '')) !== $type) {
                continue;
            }

            $url = trim((string) ($section['image_url'] ?? ''));

            if ($url !== '') {
                return $url;
            }
        }

        return '';
    }

    /**
     * @param  array<string, mixed>  $content
     * @return list<list<array<string, mixed>>>
     */
    protected static function sectionsListSources(array $content): array
    {
        $sources = [];

        if (is_array($content['sections'] ?? null)) {
            $sources[] = $content['sections'];
        }

        $structured = is_array($content['structured_sections'] ?? null) ? $content['structured_sections'] : [];
        foreach ($structured as $sections) {
            if (is_array($sections)) {
                $sources[] = $sections;
            }
        }

        return $sources;
    }

    /**
     * @param  array<string, mixed>  $content
     * @param  array{logo?: string, hero_background?: string, about?: string, contact?: string}  $urls
     * @return array<string, mixed>
     */
    protected static function applyLandingUrlsLegacyShapes(array $content, array $urls): array
    {
        if (isset($urls['logo'])) {
            $content['site_logo_url'] = $urls['logo'];
        }

        if (isset($urls['hero_background'])) {
            $content['hero_image_url'] = $urls['hero_background'];
        }

        if (isset($urls['about'])) {
            $content = self::applyTypeToFlatSections($content, 'about', $urls['about']);
        }

        if (isset($urls['contact'])) {
            $content = self::applyTypeToFlatSections($content, 'contact', $urls['contact']);
        }

        return $content;
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    protected static function applyTypeImageUrl(array $content, string $type, string $url): array
    {
        $url = trim($url);

        if ($url === '') {
            return $content;
        }

        $content = self::applyTypeToFlatSections($content, $type, $url);

        $structured = is_array($content['structured_sections'] ?? null) ? $content['structured_sections'] : [];
        foreach ($structured as $pageKey => $sections) {
            if (! is_array($sections)) {
                continue;
            }

            foreach ($sections as $index => $section) {
                if (! is_array($section)) {
                    continue;
                }

                if (! self::sectionMatchesLandingType($section, $type, (string) $pageKey)) {
                    continue;
                }

                $section['image_url'] = $url;
                $sections[$index] = $section;
            }

            $structured[$pageKey] = $sections;
        }

        $content['structured_sections'] = $structured;

        $slots = is_array($content['completed_section_slots'] ?? null) ? $content['completed_section_slots'] : [];
        foreach ($slots as $slotKey => $section) {
            if (! is_array($section)) {
                continue;
            }

            if (strtolower((string) ($section['type'] ?? '')) !== $type) {
                continue;
            }

            $section['image_url'] = $url;
            $slots[$slotKey] = $section;
        }

        $content['completed_section_slots'] = $slots;

        $pages = is_array($content['pages'] ?? null) ? $content['pages'] : [];
        $pageKey = $type === 'contact' ? WebsiteWizardPagePlan::PAGE_CONTACT : $type;

        if (isset($pages[$pageKey]) && is_array($pages[$pageKey])) {
            $pages[$pageKey]['image_url'] = $url;
            $content['pages'] = $pages;
        }

        $homeKey = WebsiteWizardPagePlan::PAGE_HOME;
        if ($structured !== [] && isset($structured[$homeKey])) {
            $content['sections'] = $structured[$homeKey];
        }

        return $content;
    }

    /**
     * @param  array<string, mixed>  $section
     */
    protected static function sectionMatchesLandingType(array $section, string $type, string $pageKey): bool
    {
        $sectionType = strtolower((string) ($section['type'] ?? ''));

        if ($sectionType === $type) {
            return true;
        }

        if ($type === 'contact' && $pageKey === WebsiteWizardPagePlan::PAGE_CONTACT && $sectionType === 'form') {
            return true;
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    protected static function applyTypeToFlatSections(array $content, string $type, string $url): array
    {
        $sections = is_array($content['sections'] ?? null) ? $content['sections'] : [];

        foreach ($sections as $index => $section) {
            if (! is_array($section)) {
                continue;
            }

            if (strtolower((string) ($section['type'] ?? '')) !== $type) {
                continue;
            }

            $section['image_url'] = $url;
            $sections[$index] = $section;
            break;
        }

        $content['sections'] = $sections;

        return $content;
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    protected static function clearTypeImageUrl(array $content, string $type): array
    {
        $sections = is_array($content['sections'] ?? null) ? $content['sections'] : [];

        foreach ($sections as $index => $section) {
            if (! is_array($section)) {
                continue;
            }

            if (strtolower((string) ($section['type'] ?? '')) !== $type) {
                continue;
            }

            unset($section['image_url'], $section['image_url_secondary']);
            $sections[$index] = $section;
        }

        $content['sections'] = $sections;

        $structured = is_array($content['structured_sections'] ?? null) ? $content['structured_sections'] : [];
        foreach ($structured as $pageKey => $pageSections) {
            if (! is_array($pageSections)) {
                continue;
            }

            foreach ($pageSections as $index => $section) {
                if (! is_array($section)) {
                    continue;
                }

                if (! self::sectionMatchesLandingType($section, $type, (string) $pageKey)) {
                    continue;
                }

                unset($section['image_url'], $section['image_url_secondary']);
                $pageSections[$index] = $section;
            }

            $structured[$pageKey] = $pageSections;
        }

        $content['structured_sections'] = $structured;

        $slots = is_array($content['completed_section_slots'] ?? null) ? $content['completed_section_slots'] : [];
        foreach ($slots as $slotKey => $section) {
            if (! is_array($section)) {
                continue;
            }

            if (strtolower((string) ($section['type'] ?? '')) !== $type) {
                continue;
            }

            unset($section['image_url'], $section['image_url_secondary']);
            $slots[$slotKey] = $section;
        }

        $content['completed_section_slots'] = $slots;

        $pages = is_array($content['pages'] ?? null) ? $content['pages'] : [];
        $pageKey = $type === 'contact' ? WebsiteWizardPagePlan::PAGE_CONTACT : $type;

        if (isset($pages[$pageKey]) && is_array($pages[$pageKey])) {
            unset($pages[$pageKey]['image_url'], $pages[$pageKey]['image_url_secondary']);
            $content['pages'] = $pages;
        }

        if ($type === 'hero' || $type === 'hero_background') {
            unset($content['hero_image_url']);
        }

        return $content;
    }

    /**
     * @param  array<string, mixed>  $content
     */
    public static function isStructureDrivenContent(array $content): bool
    {
        return WebsiteStructuredSections::usesStructureDriven($content)
            || is_array($content['structured_sections'] ?? null);
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    protected static function clearHeroFeatureImages(array $content): array
    {
        $content['sections'] = self::clearHeroFeatureImagesInList(
            is_array($content['sections'] ?? null) ? $content['sections'] : [],
        );

        $structured = is_array($content['structured_sections'] ?? null) ? $content['structured_sections'] : [];
        foreach ($structured as $pageKey => $sections) {
            if (! is_array($sections)) {
                continue;
            }

            $structured[$pageKey] = self::clearHeroFeatureImagesInList($sections);
        }

        $content['structured_sections'] = $structured;

        return $content;
    }

    /**
     * @param  list<array<string, mixed>>  $sections
     * @return list<array<string, mixed>>
     */
    protected static function clearHeroFeatureImagesInList(array $sections): array
    {
        foreach ($sections as $index => $section) {
            if (! is_array($section)) {
                continue;
            }

            if (strtolower((string) ($section['type'] ?? '')) !== 'hero') {
                continue;
            }

            unset($section['image_url']);
            $sections[$index] = $section;

            break;
        }

        return $sections;
    }
}