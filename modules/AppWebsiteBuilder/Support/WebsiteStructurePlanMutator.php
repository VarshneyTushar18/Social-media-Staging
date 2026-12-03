<?php

namespace Modules\AppWebsiteBuilder\Support;

use Illuminate\Support\Str;
use RuntimeException;

/**
 * In-memory edits to wizard structure plans (no OpenAI).
 */
final class WebsiteStructurePlanMutator
{
    /**
     * @param  array<string, mixed>  $plan
     * @return array<string, mixed>
     */
    public static function ensureSectionIds(array $plan): array
    {
        foreach ($plan['pages'] ?? [] as $pi => $page) {
            if (! is_array($page)) {
                continue;
            }

            foreach ($page['sections'] ?? [] as $si => $section) {
                if (! is_array($section)) {
                    continue;
                }

                $id = trim((string) ($section['id'] ?? ''));
                if ($id === '') {
                    $plan['pages'][$pi]['sections'][$si]['id'] = (string) Str::uuid();
                }
            }
        }

        return $plan;
    }

    /**
     * @param  array<string, mixed>  $plan
     * @return list<string>
     */
    public static function pageSlugsInPlan(array $plan): array
    {
        $slugs = [];
        foreach ($plan['pages'] ?? [] as $page) {
            if (! is_array($page)) {
                continue;
            }

            $slug = (string) ($page['slug'] ?? '');
            if ($slug !== '') {
                $slugs[] = $slug;
            }
        }

        return $slugs;
    }

    /**
     * Section types that may still be added on a page (generic may be added repeatedly).
     *
     * @param  array<string, mixed>  $plan
     * @return list<array{value: string, label: string}>
     */
    public static function addableSectionTypes(array $plan, string $pageSlug): array
    {
        $pageSlug = self::canonicalPageSlug($pageSlug);
        if ($pageSlug === '') {
            return [];
        }

        $used = [];
        foreach ($plan['pages'] ?? [] as $page) {
            if (! is_array($page) || (string) ($page['slug'] ?? '') !== $pageSlug) {
                continue;
            }

            foreach ($page['sections'] ?? [] as $section) {
                if (! is_array($section)) {
                    continue;
                }

                $type = strtolower(trim((string) ($section['type'] ?? '')));
                if ($type !== '') {
                    $used[$type] = true;
                }
            }

            break;
        }

        return WebsiteStructurePlan::sectionTypeOptionsForPage($pageSlug);
    }

    /**
     * User review edits replace AI suggestions — mark the surviving structure as user-owned.
     *
     * @param  array<string, mixed>  $plan
     * @return array<string, mixed>
     */
    public static function adoptStructureAsUserChoices(array $plan): array
    {
        $plan['customized_by_user'] = true;

        foreach ($plan['pages'] ?? [] as $pi => $page) {
            if (! is_array($page)) {
                continue;
            }

            foreach ($page['sections'] ?? [] as $si => $section) {
                if (! is_array($section)) {
                    continue;
                }

                $plan['pages'][$pi]['sections'][$si]['source'] = WebsiteStructurePlan::SOURCE_USER;
            }
        }

        return $plan;
    }

    /**
     * @return list<array{slug: string, label: string}>
     */
    public static function addablePages(array $plan): array
    {
        $present = array_fill_keys(self::pageSlugsInPlan($plan), true);
        $out = [];

        foreach (WebsiteWizardPagePlan::pageOptions() as $option) {
            $slug = (string) ($option['key'] ?? '');
            if ($slug === '' || isset($present[$slug])) {
                continue;
            }

            $out[] = [
                'slug' => $slug,
                'label' => (string) ($option['label'] ?? $slug),
            ];
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $plan
     * @return array<string, mixed>
     */
    public static function addPage(array $plan, string $slug): array
    {
        $slug = self::canonicalPageSlug($slug);
        if ($slug === '' || in_array($slug, self::pageSlugsInPlan($plan), true)) {
            throw new RuntimeException(__('This page is not available or already included.'));
        }

        $plan['pages'] ??= [];
        $plan['pages'][] = [
            'name' => WebsiteMultiPage::pageLabel($slug),
            'slug' => $slug,
            'description' => '',
            'added_by_user' => true,
            'sections' => [],
        ];

        $plan = self::ensureSectionIds($plan);

        return self::adoptStructureAsUserChoices($plan);
    }

    /**
     * @param  array<string, mixed>  $plan
     * @return array<string, mixed>
     */
    public static function removePage(array $plan, string $slug): array
    {
        $slug = self::canonicalPageSlug($slug);
        if ($slug === WebsiteWizardPagePlan::PAGE_HOME) {
            throw new RuntimeException(__('Home cannot be removed.'));
        }

        $plan['pages'] = array_values(array_filter(
            is_array($plan['pages'] ?? null) ? $plan['pages'] : [],
            fn (array $page): bool => (string) ($page['slug'] ?? '') !== $slug,
        ));

        if ($plan['pages'] === []) {
            throw new RuntimeException(__('Your site must include at least a Home page.'));
        }

        return $plan;
    }

    /**
     * @param  array<string, mixed>  $plan
     * @return array<string, mixed>
     */
    public static function updatePageField(array $plan, string $slug, string $field, string $value): array
    {
        $slug = self::canonicalPageSlug($slug);
        $value = trim($value);

        foreach ($plan['pages'] ?? [] as $pi => $page) {
            if (! is_array($page) || (string) ($page['slug'] ?? '') !== $slug) {
                continue;
            }

            if ($field === 'name') {
                $plan['pages'][$pi]['name'] = mb_substr($value, 0, 80);
            } elseif ($field === 'description') {
                $plan['pages'][$pi]['description'] = mb_substr($value, 0, 500);
            }

            return $plan;
        }

        throw new RuntimeException(__('Page not found in structure.'));
    }

    /**
     * @param  array<string, mixed>  $plan
     * @return array<string, mixed>
     */
    public static function movePage(array $plan, string $slug, string $direction): array
    {
        $slug = self::canonicalPageSlug($slug);
        $pages = is_array($plan['pages'] ?? null) ? array_values($plan['pages']) : [];
        $index = null;

        foreach ($pages as $i => $page) {
            if (is_array($page) && (string) ($page['slug'] ?? '') === $slug) {
                $index = $i;
                break;
            }
        }

        if ($index === null) {
            throw new RuntimeException(__('Page not found.'));
        }

        $target = match ($direction) {
            'up' => $index - 1,
            'down' => $index + 1,
            default => $index,
        };

        if ($target < 0 || $target >= count($pages)) {
            return $plan;
        }

        if ($slug === WebsiteWizardPagePlan::PAGE_HOME || (string) ($pages[$target]['slug'] ?? '') === WebsiteWizardPagePlan::PAGE_HOME) {
            // Keep Home first in navigation order.
            return $plan;
        }

        $tmp = $pages[$index];
        $pages[$index] = $pages[$target];
        $pages[$target] = $tmp;
        $plan['pages'] = $pages;

        return $plan;
    }

    /**
     * @param  array<string, mixed>  $plan
     * @return array<string, mixed>
     */
    public static function addSection(array $plan, string $pageSlug, string $sectionType): array
    {
        $pageSlug = self::canonicalPageSlug($pageSlug);
        $sectionType = strtolower(trim($sectionType));
        $allowed = WebsiteStructurePlan::sectionTypesForPage($pageSlug);

        if (! in_array($sectionType, $allowed, true)) {
            throw new RuntimeException(__('That section type is not allowed on this page.'));
        }

        foreach ($plan['pages'] ?? [] as $pi => $page) {
            if (! is_array($page) || (string) ($page['slug'] ?? '') !== $pageSlug) {
                continue;
            }

            $sections = is_array($page['sections'] ?? null) ? $page['sections'] : [];
            foreach ($sections as $section) {
                if (
                    is_array($section)
                    && (string) ($section['type'] ?? '') === $sectionType
                    && $sectionType !== 'generic'
                ) {
                    throw new RuntimeException(__('This page already has a section of that type.'));
                }
            }

            $order = count($sections) + 1;
            $sections[] = [
                'id' => (string) Str::uuid(),
                'name' => Str::headline(str_replace('_', ' ', $sectionType)),
                'type' => $sectionType,
                'description' => '',
                'order' => $order,
                'source' => WebsiteStructurePlan::SOURCE_USER,
            ];

            $plan['pages'][$pi]['sections'] = $sections;

            return $plan;
        }

        throw new RuntimeException(__('Page not found.'));
    }

    /**
     * @param  array<string, mixed>  $plan
     * @return array<string, mixed>
     */
    public static function removeSection(array $plan, string $pageSlug, string $sectionId): array
    {
        $pageSlug = self::canonicalPageSlug($pageSlug);
        $sectionId = trim($sectionId);

        foreach ($plan['pages'] ?? [] as $pi => $page) {
            if (! is_array($page) || (string) ($page['slug'] ?? '') !== $pageSlug) {
                continue;
            }

            $sections = is_array($page['sections'] ?? null) ? $page['sections'] : [];
            $filtered = array_values(array_filter(
                $sections,
                fn (array $section): bool => (string) ($section['id'] ?? '') !== $sectionId,
            ));

            if (count($filtered) === count($sections)) {
                throw new RuntimeException(__('Section not found.'));
            }

            if ($filtered === []) {
                throw new RuntimeException(__('Each page must keep at least one section.'));
            }

            $plan['pages'][$pi]['sections'] = self::renumberSections($filtered);

            return $plan;
        }

        throw new RuntimeException(__('Page not found.'));
    }

    /**
     * @param  array<string, mixed>  $plan
     * @return array<string, mixed>
     */
    public static function updateSectionField(
        array $plan,
        string $pageSlug,
        string $sectionId,
        string $field,
        string $value,
    ): array {
        $pageSlug = self::canonicalPageSlug($pageSlug);
        $sectionId = trim($sectionId);
        $value = trim($value);

        foreach ($plan['pages'] ?? [] as $pi => $page) {
            if (! is_array($page) || (string) ($page['slug'] ?? '') !== $pageSlug) {
                continue;
            }

            foreach ($page['sections'] ?? [] as $si => $section) {
                if (! is_array($section) || (string) ($section['id'] ?? '') !== $sectionId) {
                    continue;
                }

                if ($field === 'name') {
                    $plan['pages'][$pi]['sections'][$si]['name'] = mb_substr($value, 0, 120);
                } elseif ($field === 'description') {
                    $plan['pages'][$pi]['sections'][$si]['description'] = mb_substr($value, 0, 500);
                } elseif ($field === 'type') {
                    $type = strtolower($value);
                    $allowed = WebsiteStructurePlan::sectionTypesForPage($pageSlug);
                    if (! in_array($type, $allowed, true)) {
                        throw new RuntimeException(__('Invalid section type for this page.'));
                    }
                    $plan['pages'][$pi]['sections'][$si]['type'] = $type;
                }

                return $plan;
            }
        }

        throw new RuntimeException(__('Section not found.'));
    }

    /**
     * @param  array<string, mixed>  $plan
     * @return array<string, mixed>
     */
    public static function moveSection(array $plan, string $pageSlug, string $sectionId, string $direction): array
    {
        $pageSlug = self::canonicalPageSlug($pageSlug);

        foreach ($plan['pages'] ?? [] as $pi => $page) {
            if (! is_array($page) || (string) ($page['slug'] ?? '') !== $pageSlug) {
                continue;
            }

            $sections = is_array($page['sections'] ?? null) ? array_values($page['sections']) : [];
            $index = null;

            foreach ($sections as $i => $section) {
                if (is_array($section) && (string) ($section['id'] ?? '') === $sectionId) {
                    $index = $i;
                    break;
                }
            }

            if ($index === null) {
                throw new RuntimeException(__('Section not found.'));
            }

            $target = match ($direction) {
                'up' => $index - 1,
                'down' => $index + 1,
                default => $index,
            };

            if ($target < 0 || $target >= count($sections)) {
                return $plan;
            }

            $tmp = $sections[$index];
            $sections[$index] = $sections[$target];
            $sections[$target] = $tmp;
            $plan['pages'][$pi]['sections'] = self::renumberSections($sections);

            return $plan;
        }

        throw new RuntimeException(__('Page not found.'));
    }

    /**
     * @param  array<string, mixed>  $plan
     * @return array<string, mixed>
     */
    public static function moveSectionToPage(
        array $plan,
        string $fromPageSlug,
        string $sectionId,
        string $toPageSlug,
    ): array {
        $fromPageSlug = self::canonicalPageSlug($fromPageSlug);
        $toPageSlug = self::canonicalPageSlug($toPageSlug);

        if ($fromPageSlug === $toPageSlug) {
            return $plan;
        }

        $moving = null;
        $fromPi = null;

        foreach ($plan['pages'] ?? [] as $pi => $page) {
            if (! is_array($page) || (string) ($page['slug'] ?? '') !== $fromPageSlug) {
                continue;
            }

            $fromPi = $pi;
            $sections = is_array($page['sections'] ?? null) ? $page['sections'] : [];

            foreach ($sections as $si => $section) {
                if (is_array($section) && (string) ($section['id'] ?? '') === $sectionId) {
                    $moving = $section;
                    unset($sections[$si]);
                    $plan['pages'][$pi]['sections'] = self::renumberSections(array_values($sections));
                    break 2;
                }
            }
        }

        if ($moving === null || $fromPi === null) {
            throw new RuntimeException(__('Section not found.'));
        }

        $type = (string) ($moving['type'] ?? '');
        $allowed = WebsiteStructurePlan::sectionTypesForPage($toPageSlug);
        if ($type !== '' && ! in_array($type, $allowed, true)) {
            throw new RuntimeException(__('This section type cannot be placed on the target page.'));
        }

        foreach ($plan['pages'] ?? [] as $pi => $page) {
            if (! is_array($page) || (string) ($page['slug'] ?? '') !== $toPageSlug) {
                continue;
            }

            $sections = is_array($page['sections'] ?? null) ? $page['sections'] : [];
            foreach ($sections as $section) {
                if (
                    is_array($section)
                    && (string) ($section['type'] ?? '') === $type
                    && $type !== 'generic'
                ) {
                    throw new RuntimeException(__('Target page already has a section of that type.'));
                }
            }

            $moving['order'] = count($sections) + 1;
            $sections[] = $moving;
            $plan['pages'][$pi]['sections'] = self::renumberSections($sections);

            return $plan;
        }

        throw new RuntimeException(__('Target page not found.'));
    }

    /**
     * @param  list<array<string, mixed>>  $sections
     * @return list<array<string, mixed>>
     */
    private static function renumberSections(array $sections): array
    {
        $order = 1;
        foreach ($sections as $i => $section) {
            if (! is_array($section)) {
                continue;
            }
            $section['order'] = $order;
            $sections[$i] = $section;
            $order++;
        }

        return $sections;
    }

    private static function canonicalPageSlug(string $slug): string
    {
        $slug = Str::slug(trim($slug), '_');

        return in_array($slug, collect(WebsiteWizardPagePlan::pageOptions())->pluck('key')->all(), true)
            ? $slug
            : '';
    }
}