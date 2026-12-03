<?php

namespace Modules\AppWebsiteBuilder\Support;

/**
 * Maps structure_plan + structured_sections into generated_content for preview/publish/export.
 */
final class WebsiteStructuredSiteAssembler
{
    /**
     * @param  array<string, mixed>  $content
     * @param  array{pages?: list<array<string, mixed>>}  $structurePlan
     * @param  list<string>  $selectedPages
     * @return array<string, mixed>
     */
    public static function finalizeMultiPage(array $content, array $structurePlan, array $selectedPages): array
    {
        $landingImageUrls = WebsiteStructuredLandingImages::extractLandingUrls($content);
        $slotImageUrls = WebsiteStructuredLandingImages::collectStructureSlotImageUrls($content);

        $selectedPages = WebsiteWizardPagePlan::normalizeSelection($selectedPages);
        $structurePlan = WebsiteStructurePlan::filterToPageKeys($structurePlan, $selectedPages);
        $structurePlan = WebsiteSectionSlots::enrichStructurePlanSlots($structurePlan);

        $content['structure_driven'] = true;
        $content['structure_plan'] = $structurePlan;
        $content['requested_pages'] = WebsiteStructurePlan::canonicalPageKeys($structurePlan);
        $content['multi_page'] = count($content['requested_pages']) > 1;

        $structured = is_array($content['structured_sections'] ?? null)
            ? $content['structured_sections']
            : [];

        $completedSlots = is_array($content['completed_section_slots'] ?? null)
            ? $content['completed_section_slots']
            : [];

        /** @var array<string, list<string>> $pageSectionOrders */
        $pageSectionOrders = [];
        /** @var array<string, list<string>> $pageSectionSlotOrders */
        $pageSectionSlotOrders = [];

        foreach ($structurePlan['pages'] ?? [] as $page) {
            if (! is_array($page)) {
                continue;
            }

            $slug = (string) ($page['slug'] ?? '');
            if ($slug === '') {
                continue;
            }

            $typeOrder = [];
            $slotOrder = [];
            $renderableSections = [];

            foreach ($page['sections'] ?? [] as $planSection) {
                if (! is_array($planSection)) {
                    continue;
                }

                $type = strtolower(trim((string) ($planSection['type'] ?? '')));
                if ($type === '') {
                    continue;
                }

                $slot = WebsiteSectionSlots::slotForPlanSection($planSection, $slug);
                if (in_array($slot, $slotOrder, true)) {
                    continue;
                }

                $generated = self::matchGeneratedSection($structured, $completedSlots, $slug, $planSection);

                if ($generated === null) {
                    continue;
                }

                $generated = WebsiteStructuredLandingImages::attachSlotImageUrl($generated, $slotImageUrls, $slot);

                if (in_array($type, ['about', 'contact'], true) && trim((string) ($generated['image_url'] ?? '')) === '') {
                    $legacyKey = $type;
                    if (isset($landingImageUrls[$legacyKey])) {
                        $generated['image_url'] = $landingImageUrls[$legacyKey];
                    }
                }

                if (isset($completedSlots[$slot]) && is_array($completedSlots[$slot])) {
                    $completedSlots[$slot] = WebsiteStructuredLandingImages::attachSlotImageUrl(
                        $completedSlots[$slot],
                        $slotImageUrls,
                        $slot,
                    );
                }

                $typeOrder[] = $type;
                $slotOrder[] = $slot;
                $renderableSections[] = $generated;
            }

            if ($typeOrder !== []) {
                $pageSectionOrders[$slug] = $typeOrder;
                $pageSectionSlotOrders[$slug] = $slotOrder;
                $structured[$slug] = self::orderedSectionsBySlots($renderableSections, $slotOrder);
            }
        }

        $content['structured_sections'] = $structured;
        $content['completed_section_slots'] = $completedSlots;
        $content['page_section_orders'] = $pageSectionOrders;
        $content['page_section_slot_orders'] = $pageSectionSlotOrders;

        $structurePlan = WebsiteSectionSlots::enrichStructurePlanSlots($structurePlan);
        WebsiteSectionDuplicateGuard::assertStructurePlanSlots($structurePlan);
        $content['structure_plan'] = $structurePlan;

        $homeTypes = $pageSectionOrders[WebsiteWizardPagePlan::PAGE_HOME] ?? [];
        $content['sections'] = $structured[WebsiteWizardPagePlan::PAGE_HOME] ?? [];
        $content['body_section_order'] = array_values(array_filter(
            $homeTypes,
            fn (string $t): bool => ! in_array($t, ['hero', 'footer'], true),
        ));

        if (is_array($content['layout_config'] ?? null)) {
            $content['layout_config'] = WebsiteAiLayout::normalizeStoredLayout($content['layout_config']);
            $content['layout_config']['sections'] = $homeTypes !== []
                ? $homeTypes
                : array_merge(['hero'], $content['body_section_order']);
            $content['layout_config'] = WebsitePromptSkinStability::ensureLayoutConfigSkinOnSave(
                $content['layout_config'],
                trim((string) ($content['user_prompt'] ?? '')),
                trim((string) ($content['site_type'] ?? $content['site_name'] ?? '')),
                WebsitePromptSkinStability::isPromptGeneratedWebsite($content),
            );
        }

        $pages = [];
        foreach ($content['requested_pages'] as $pageKey) {
            if ($pageKey === WebsiteWizardPagePlan::PAGE_HOME) {
                continue;
            }

            $sections = $structured[$pageKey] ?? [];
            $pages[$pageKey] = self::legacyPageBlob($pageKey, $sections, $content);
        }

        if (in_array(WebsiteWizardPagePlan::PAGE_BLOG, $content['requested_pages'], true)) {
            $content['blog_page_requested'] = true;
            if (! isset($pages[WebsiteWizardPagePlan::PAGE_BLOG])) {
                $pages[WebsiteWizardPagePlan::PAGE_BLOG] = WebsiteBlogPageContent::buildPage($content);
            }
        }

        $content['pages'] = $pages;
        $content['nav_links'] = WebsiteMultiPage::navLinksForContent($content, WebsiteMultiPage::NAV_MODE_RELATIVE);

        $content = WebsiteSectionSlots::syncSiteGenerationStatus($content);

        return WebsiteStructuredLandingImages::applyStructureChromeUrls($content, $landingImageUrls);
    }

    /**
     * @param  array<string, list<array<string, mixed>>>  $structured
     * @param  array<string, mixed>  $completedSlots
     * @param  array<string, mixed>  $planSection
     * @return array<string, mixed>|null
     */
    protected static function matchGeneratedSection(
        array $structured,
        array $completedSlots,
        string $pageSlug,
        array $planSection,
    ): ?array {
        $slot = WebsiteSectionSlots::slotForPlanSection($planSection, $pageSlug);

        if (isset($completedSlots[$slot]) && is_array($completedSlots[$slot])) {
            $fromSlot = $completedSlots[$slot];
            if (($fromSlot['generation_status'] ?? '') === WebsiteSectionSlots::STATUS_COMPLETED) {
                return $fromSlot;
            }
        }

        foreach ($structured[$pageSlug] ?? [] as $section) {
            if (! is_array($section)) {
                continue;
            }

            if (! WebsiteSectionSlots::sectionMatchesSlot($section, $slot)) {
                continue;
            }

            if (($section['generation_status'] ?? '') !== WebsiteSectionSlots::STATUS_COMPLETED) {
                continue;
            }

            return $section;
        }

        return null;
    }

    /**
     * @param  list<array<string, mixed>>  $sections
     * @param  list<string>  $slotOrder
     * @return list<array<string, mixed>>
     */
    protected static function orderedSectionsBySlots(array $sections, array $slotOrder): array
    {
        $bySlot = [];

        foreach ($sections as $section) {
            if (! is_array($section)) {
                continue;
            }

            $slot = trim((string) ($section['structure_slot'] ?? ''));
            if ($slot === '') {
                $slot = WebsiteSectionSlots::legacySlotFromSection($section);
            }

            $bySlot[$slot] = $section;
        }

        $out = [];
        foreach ($slotOrder as $slot) {
            if (isset($bySlot[$slot])) {
                $out[] = $bySlot[$slot];
            }
        }

        return $out;
    }

    /**
     * Legacy `pages.*` blob for subpage intro + image pipeline hints.
     *
     * @param  list<array<string, mixed>>  $sections
     * @return array<string, mixed>
     */
    protected static function legacyPageBlob(string $pageKey, array $sections, array $content): array
    {
        $structureDriven = WebsiteStructuredSections::usesStructureDriven($content);

        $primaryType = match ($pageKey) {
            WebsiteWizardPagePlan::PAGE_ABOUT => 'about',
            WebsiteWizardPagePlan::PAGE_SERVICES => 'services',
            WebsiteWizardPagePlan::PAGE_CONTACT => 'contact',
            default => null,
        };

        $first = is_array($sections[0] ?? null) ? $sections[0] : [];

        if ($structureDriven) {
            $pageName = '';

            foreach ($content['structure_plan']['pages'] ?? [] as $planPage) {
                if (! is_array($planPage) || (string) ($planPage['slug'] ?? '') !== $pageKey) {
                    continue;
                }

                $pageName = trim((string) ($planPage['name'] ?? ''));
                break;
            }

            if ($pageName === '') {
                $pageName = WebsiteMultiPage::pageLabel($pageKey);
            }

            $headline = trim((string) data_get($first, 'headline', ''));
            if ($headline === '') {
                $headline = $pageName;
            }

            $blob = [
                'type' => $primaryType ?? strtolower((string) data_get($first, 'type', 'generic')),
                'headline' => $headline,
                'body' => '',
                'subheadline' => mb_substr(trim((string) ($content['tagline'] ?? '')), 0, 220),
                'image_url' => trim((string) data_get($first, 'image_url', '')),
                'image_alt' => trim((string) data_get($first, 'image_alt', $headline)),
            ];

            return $blob;
        }

        if ($primaryType !== null) {
            foreach ($sections as $section) {
                if (strtolower((string) ($section['type'] ?? '')) === $primaryType) {
                    return $section;
                }
            }

            foreach ($sections as $section) {
                if (filled($section['headline'] ?? null) || filled($section['body'] ?? null)) {
                    return array_merge($section, ['type' => $primaryType]);
                }
            }
        }

        return is_array($first) ? $first : [];
    }
}