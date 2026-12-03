<?php

namespace Modules\AppWebsiteBuilder\Support;

use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Deterministic duplicate-section detection for structure-driven prompt sites only.
 */
final class WebsiteSectionDuplicateGuard
{
    /** Minimum normalized characters before two sections are compared as duplicates. */
    public const SUBSTANTIAL_COMPARE_MIN = 48;

    /**
     * @param  list<array<string, mixed>>  $sections
     */
    public static function assertUniqueSlotsOnPage(array $sections, string $pageName): void
    {
        $seen = [];

        foreach ($sections as $section) {
            if (! is_array($section)) {
                continue;
            }

            $slot = trim((string) ($section['structure_slot'] ?? ''));
            if ($slot === '') {
                continue;
            }

            if (isset($seen[$slot])) {
                throw new RuntimeException(__('Duplicate section slot :slot on :page.', [
                    'slot' => $slot,
                    'page' => $pageName,
                ]));
            }

            $seen[$slot] = true;
        }
    }

    /**
     * @param  array{pages?: list<array<string, mixed>>}  $plan
     */
    public static function assertStructurePlanSlots(array $plan): void
    {
        if (! is_array($plan['pages'] ?? null)) {
            return;
        }

        $globalSeen = [];

        foreach ($plan['pages'] ?? [] as $page) {
            if (! is_array($page)) {
                continue;
            }

            $slug = (string) ($page['slug'] ?? '');
            $pageName = (string) ($page['name'] ?? WebsiteMultiPage::pageLabel($slug));
            $sections = is_array($page['sections'] ?? null) ? $page['sections'] : [];

            self::assertUniqueSlotsOnPage($sections, $pageName);

            foreach ($sections as $section) {
                if (! is_array($section)) {
                    continue;
                }

                $slot = trim((string) ($section['structure_slot'] ?? ''));
                if ($slot === '') {
                    continue;
                }

                if (isset($globalSeen[$slot])) {
                    throw new RuntimeException(__('Duplicate structure slot :slot in the site plan.', ['slot' => $slot]));
                }

                $globalSeen[$slot] = true;
            }
        }
    }

    public static function normalizedComparableText(string $text): string
    {
        $text = WebsiteSectionContentSchemas::coerceText($text);
        $text = mb_strtolower($text);
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return trim($text);
    }

    /**
     * @param  array<string, mixed>  $section
     */
    public static function sectionContentFingerprint(array $section): ?string
    {
        $parts = [];

        foreach (['headline', 'subheadline', 'body'] as $key) {
            $chunk = self::normalizedComparableText((string) ($section[$key] ?? ''));
            if ($chunk !== '') {
                $parts[] = $chunk;
            }
        }

        $items = $section['items'] ?? null;
        if (is_array($items) && $items !== []) {
            $parts[] = json_encode($items, JSON_UNESCAPED_UNICODE) ?: '';
        }

        $combined = trim(implode("\n", array_filter($parts, fn (string $p): bool => $p !== '')));

        if (mb_strlen($combined) < self::SUBSTANTIAL_COMPARE_MIN) {
            return null;
        }

        return hash('sha256', $combined);
    }

    /**
     * @param  array<string, mixed>  $content
     * @return list<array{code: string, page: string, slots: list<string>, message: string}>
     */
    public static function collectIssues(array $content): array
    {
        if (! WebsiteSectionSlots::usesSectionRecovery($content)) {
            return [];
        }

        $issues = [];

        foreach ($content['structure_plan']['pages'] ?? [] as $page) {
            if (! is_array($page)) {
                continue;
            }

            $slug = (string) ($page['slug'] ?? '');
            if ($slug === '') {
                continue;
            }

            $issues = array_merge($issues, self::issuesForPage($content, $slug));
        }

        $issues = array_merge($issues, self::issuesForSlotOrders($content));
        $issues = array_merge($issues, self::issuesForPayloadReuse($content));

        return $issues;
    }

    /**
     * @param  array<string, mixed>  $content
     */
    public static function assertNoBlockingDuplicates(array $content): void
    {
        $blocking = array_filter(
            self::collectIssues($content),
            fn (array $row): bool => in_array($row['code'], [
                'duplicate_slot_order',
                'duplicate_content',
                'shared_payload',
                'intro_body_duplicate',
            ], true),
        );

        if ($blocking === []) {
            return;
        }

        $messages = array_map(
            static fn (array $row): string => (string) $row['message'],
            array_slice(array_values($blocking), 0, 8),
        );

        throw ValidationException::withMessages([
            'publish' => __('Cannot publish: duplicate or conflicting section content. :details', [
                'details' => implode(' ', $messages),
            ]),
        ]);
    }

    /**
     * After generating a section payload, detect substantial duplicate copy on the same page.
     *
     * @param  array<string, list<array<string, mixed>>>  $structured
     * @param  array<string, mixed>  $completedSlots
     */
    public static function findDuplicateSlotOnPage(
        array $structured,
        array $completedSlots,
        string $pageSlug,
        string $slot,
        array $newSection,
    ): ?string {
        $fingerprint = self::sectionContentFingerprint($newSection);

        if ($fingerprint === null) {
            return null;
        }

        $candidates = [];

        foreach ($completedSlots as $otherSlot => $payload) {
            if (! is_array($payload) || $otherSlot === $slot) {
                continue;
            }

            if (WebsiteSectionSlots::pageSlugFromSlot($otherSlot) !== $pageSlug) {
                continue;
            }

            if (($payload['generation_status'] ?? '') !== WebsiteSectionSlots::STATUS_COMPLETED) {
                continue;
            }

            $candidates[$otherSlot] = $payload;
        }

        foreach ($structured[$pageSlug] ?? [] as $section) {
            if (! is_array($section)) {
                continue;
            }

            $sectionSlot = trim((string) ($section['structure_slot'] ?? ''));
            if ($sectionSlot === '' || $sectionSlot === $slot) {
                continue;
            }

            if (($section['generation_status'] ?? '') !== WebsiteSectionSlots::STATUS_COMPLETED) {
                continue;
            }

            $candidates[$sectionSlot] = $section;
        }

        foreach ($candidates as $otherSlot => $payload) {
            $otherFp = self::sectionContentFingerprint($payload);

            if ($otherFp !== null && hash_equals($fingerprint, $otherFp)) {
                return $otherSlot;
            }
        }

        return null;
    }

    /**
     * @param  list<string>  $slotOrder
     * @return list<string>
     */
    public static function dedupeSlotOrderPreserveSequence(array $slotOrder): array
    {
        $seen = [];
        $out = [];

        foreach ($slotOrder as $slot) {
            $slot = (string) $slot;
            if ($slot === '' || isset($seen[$slot])) {
                continue;
            }

            $seen[$slot] = true;
            $out[] = $slot;
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $content
     * @return list<array{code: string, page: string, slots: list<string>, message: string}>
     */
    protected static function issuesForPage(array $content, string $pageSlug): array
    {
        $issues = [];
        $fingerprints = [];
        $slotOrders = is_array($content['page_section_slot_orders'][$pageSlug] ?? null)
            ? $content['page_section_slot_orders'][$pageSlug]
            : [];

        $slotsToCheck = $slotOrders !== []
            ? $slotOrders
            : self::slotsFromPlanPage($content, $pageSlug);

        foreach ($slotsToCheck as $slot) {
            $slot = (string) $slot;
            $payload = WebsiteSectionSlots::completedPayloadForSlot($content, $slot);

            if ($payload === null) {
                continue;
            }

            $fp = self::sectionContentFingerprint($payload);

            if ($fp === null) {
                continue;
            }

            if (isset($fingerprints[$fp])) {
                $other = $fingerprints[$fp];
                $pageLabel = WebsiteMultiPage::pageLabel($pageSlug);
                $issues[] = [
                    'code' => 'duplicate_content',
                    'page' => $pageSlug,
                    'slots' => [$slot, $other],
                    'message' => __('Page :page has duplicate content between sections :a and :b.', [
                        'page' => $pageLabel,
                        'a' => $slot,
                        'b' => $other,
                    ]),
                ];
            } else {
                $fingerprints[$fp] = $slot;
            }
        }

        if ($pageSlug !== WebsiteWizardPagePlan::PAGE_HOME) {
            $introFp = self::introSubheadlineFingerprint($pageSlug, $content);
            $firstSlot = $slotOrders[0] ?? null;

            if ($introFp !== null && is_string($firstSlot) && $firstSlot !== '') {
                $first = WebsiteSectionSlots::completedPayloadForSlot($content, $firstSlot);
                $bodyFp = is_array($first) ? self::sectionContentFingerprint($first) : null;

                if ($bodyFp !== null && hash_equals($introFp, $bodyFp)) {
                    $issues[] = [
                        'code' => 'intro_body_duplicate',
                        'page' => $pageSlug,
                        'slots' => [$firstSlot],
                        'message' => __('Page :page intro repeats the first body section. Refresh preview or retry the section.', [
                            'page' => WebsiteMultiPage::pageLabel($pageSlug),
                        ]),
                    ];
                }
            }
        }

        return $issues;
    }

    /**
     * @param  array<string, mixed>  $content
     * @return list<array{code: string, page: string, slots: list<string>, message: string}>
     */
    protected static function issuesForSlotOrders(array $content): array
    {
        $issues = [];
        $orders = is_array($content['page_section_slot_orders'] ?? null)
            ? $content['page_section_slot_orders']
            : [];

        foreach ($orders as $pageSlug => $slots) {
            if (! is_array($slots)) {
                continue;
            }

            $seen = [];
            $dupes = [];

            foreach ($slots as $slot) {
                $slot = (string) $slot;
                if ($slot === '') {
                    continue;
                }

                if (isset($seen[$slot])) {
                    $dupes[$slot] = true;
                }

                $seen[$slot] = true;
            }

            if ($dupes !== []) {
                $issues[] = [
                    'code' => 'duplicate_slot_order',
                    'page' => (string) $pageSlug,
                    'slots' => array_keys($dupes),
                    'message' => __('Page :page lists duplicate section slots in the render order.', [
                        'page' => WebsiteMultiPage::pageLabel((string) $pageSlug),
                    ]),
                ];
            }
        }

        return $issues;
    }

    /**
     * Detect the same completed payload object serialized for multiple slots (accidental reference reuse).
     *
     * @param  array<string, mixed>  $content
     * @return list<array{code: string, page: string, slots: list<string>, message: string}>
     */
    protected static function issuesForPayloadReuse(array $content): array
    {
        $completed = is_array($content['completed_section_slots'] ?? null)
            ? $content['completed_section_slots']
            : [];

        $serialized = [];
        $issues = [];

        foreach ($completed as $slot => $payload) {
            if (! is_array($payload) || ($payload['generation_status'] ?? '') !== WebsiteSectionSlots::STATUS_COMPLETED) {
                continue;
            }

            $blob = json_encode($payload, JSON_UNESCAPED_UNICODE);
            if ($blob === false) {
                continue;
            }

            $page = WebsiteSectionSlots::pageSlugFromSlot((string) $slot);

            if (isset($serialized[$page][$blob])) {
                $other = $serialized[$page][$blob];
                $issues[] = [
                    'code' => 'shared_payload',
                    'page' => $page,
                    'slots' => [(string) $slot, $other],
                    'message' => __('Page :page reuses identical section data for :a and :b.', [
                        'page' => WebsiteMultiPage::pageLabel($page),
                        'a' => $slot,
                        'b' => $other,
                    ]),
                ];
            } else {
                $serialized[$page][$blob] = (string) $slot;
            }
        }

        return $issues;
    }

    /**
     * @param  array<string, mixed>  $content
     * @return list<string>
     */
    protected static function slotsFromPlanPage(array $content, string $pageSlug): array
    {
        $slots = [];

        foreach ($content['structure_plan']['pages'] ?? [] as $page) {
            if (! is_array($page) || (string) ($page['slug'] ?? '') !== $pageSlug) {
                continue;
            }

            foreach ($page['sections'] ?? [] as $section) {
                if (! is_array($section)) {
                    continue;
                }

                $slots[] = WebsiteSectionSlots::slotForPlanSection($section, $pageSlug);
            }
        }

        return $slots;
    }

    /**
     * @param  array<string, mixed>  $content
     */
    protected static function introSubheadlineFingerprint(string $pageKey, array $content): ?string
    {
        $siteName = WebsiteLandingHeaderCopy::shortSiteName(trim((string) ($content['site_name'] ?? '')));
        $intro = WebsiteSubpageLayout::pageIntro($pageKey, $content, $siteName);
        $sub = self::normalizedComparableText((string) ($intro['subheadline'] ?? ''));

        if (mb_strlen($sub) < self::SUBSTANTIAL_COMPARE_MIN) {
            return null;
        }

        return hash('sha256', $sub);
    }
}