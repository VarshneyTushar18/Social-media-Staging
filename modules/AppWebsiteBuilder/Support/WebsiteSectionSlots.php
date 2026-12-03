<?php

namespace Modules\AppWebsiteBuilder\Support;

/**
 * Stable section identity, manifests, and slot-based matching for structure-driven prompt sites.
 */
final class WebsiteSectionSlots
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_FAILED = 'failed';

    /** Processing older than this (seconds) is treated as stale and retryable. */
    public const STALE_PROCESSING_SECONDS = 900;

    /**
     * @param  array<string, mixed>  $planSection
     */
    public static function slotForPlanSection(array $planSection, string $pageSlug): string
    {
        $existing = trim((string) ($planSection['structure_slot'] ?? ''));

        if ($existing !== '') {
            return $existing;
        }

        $type = strtolower(trim((string) ($planSection['type'] ?? '')));
        $order = (int) ($planSection['order'] ?? 1);

        return WebsiteSectionContentSchemas::sectionSlotKey($pageSlug, $type, max(1, $order));
    }

    /**
     * @param  array{pages?: list<array<string, mixed>>}  $structurePlan
     * @return array{pages?: list<array<string, mixed>>}
     */
    public static function enrichStructurePlanSlots(array $structurePlan): array
    {
        foreach ($structurePlan['pages'] ?? [] as $pi => $page) {
            if (! is_array($page)) {
                continue;
            }

            $slug = (string) ($page['slug'] ?? '');

            foreach ($page['sections'] ?? [] as $si => $section) {
                if (! is_array($section)) {
                    continue;
                }

                $structurePlan['pages'][$pi]['sections'][$si]['structure_slot'] = self::slotForPlanSection($section, $slug);
            }
        }

        return $structurePlan;
    }

    /**
     * @param  array<string, mixed>  $content
     */
    public static function usesSectionRecovery(array $content): bool
    {
        return WebsiteStructuredSections::usesStructureDriven($content)
            && is_array($content['structure_plan']['pages'] ?? null);
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>|null
     */
    public static function completedPayloadForSlot(array $content, string $slot): ?array
    {
        $slots = is_array($content['completed_section_slots'] ?? null) ? $content['completed_section_slots'] : [];

        if (isset($slots[$slot]) && is_array($slots[$slot])) {
            $section = $slots[$slot];

            if (($section['generation_status'] ?? '') === self::STATUS_COMPLETED) {
                return $section;
            }
        }

        foreach (WebsiteStructuredSections::sectionsForPage($content, self::pageSlugFromSlot($slot)) as $section) {
            if (! is_array($section)) {
                continue;
            }

            if (self::sectionMatchesSlot($section, $slot)
                && ($section['generation_status'] ?? '') === self::STATUS_COMPLETED) {
                return $section;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $section
     */
    public static function sectionMatchesSlot(array $section, string $slot): bool
    {
        $sectionSlot = trim((string) ($section['structure_slot'] ?? ''));

        if ($sectionSlot !== '' && $sectionSlot === $slot) {
            return true;
        }

        if ($sectionSlot !== '') {
            return false;
        }

        return self::legacySlotFromSection($section) === $slot;
    }

    /**
     * @param  array<string, mixed>  $section
     */
    public static function legacySlotFromSection(array $section, ?string $pageSlug = null): string
    {
        $pageSlug ??= strtolower(trim((string) ($section['page_slug'] ?? 'home')));
        $type = strtolower(trim((string) ($section['type'] ?? '')));
        $order = (int) ($section['order'] ?? 1);

        return WebsiteSectionContentSchemas::sectionSlotKey($pageSlug, $type, max(1, $order));
    }

    public static function pageSlugFromSlot(string $slot): string
    {
        $parts = explode(':', $slot, 3);

        return $parts[0] ?? WebsiteWizardPagePlan::PAGE_HOME;
    }

    /**
     * @param  array<string, mixed>  $planSection
     * @param  array<string, mixed>  $content
     */
    public static function matchCompletedSection(array $content, string $pageSlug, array $planSection): ?array
    {
        $slot = self::slotForPlanSection($planSection, $pageSlug);

        return self::completedPayloadForSlot($content, $slot);
    }

    /**
     * @param  list<array<string, mixed>>  $sections
     * @return list<array<string, mixed>>
     */
    public static function upsertSectionBySlot(array $sections, array $section): array
    {
        $slot = trim((string) ($section['structure_slot'] ?? ''));

        if ($slot === '') {
            $slot = self::legacySlotFromSection($section);
            $section['structure_slot'] = $slot;
        }

        foreach ($sections as $index => $existing) {
            if (! is_array($existing)) {
                continue;
            }

            if (self::sectionMatchesSlot($existing, $slot)) {
                $sections[$index] = $section;

                return array_values($sections);
            }
        }

        $sections[] = $section;

        return array_values($sections);
    }

    /**
     * @param  array<string, mixed>  $content
     * @return list<array{
     *   slot: string,
     *   page_slug: string,
     *   page_name: string,
     *   type: string,
     *   name: string,
     *   order: int,
     *   status: string,
     *   error: string,
     *   retryable: bool,
     * }>
     */
    public static function manifest(array $content): array
    {
        if (! self::usesSectionRecovery($content)) {
            return [];
        }

        $plan = $content['structure_plan'];
        $rows = [];

        foreach ($plan['pages'] ?? [] as $page) {
            if (! is_array($page)) {
                continue;
            }

            $slug = (string) ($page['slug'] ?? '');
            $pageName = (string) ($page['name'] ?? WebsiteMultiPage::pageLabel($slug));

            foreach ($page['sections'] ?? [] as $planSection) {
                if (! is_array($planSection)) {
                    continue;
                }

                $slot = self::slotForPlanSection($planSection, $slug);
                $status = strtolower(trim((string) ($planSection['generation_status'] ?? self::STATUS_PENDING)));
                $completed = self::completedPayloadForSlot($content, $slot) !== null;

                if ($completed) {
                    $status = self::STATUS_COMPLETED;
                } elseif ($status === self::STATUS_PROCESSING && self::isStaleProcessing($planSection)) {
                    $status = self::STATUS_PENDING;
                }

                $rows[] = [
                    'slot' => $slot,
                    'page_slug' => $slug,
                    'page_name' => $pageName,
                    'type' => strtolower(trim((string) ($planSection['type'] ?? ''))),
                    'name' => trim((string) ($planSection['name'] ?? '')),
                    'order' => (int) ($planSection['order'] ?? 1),
                    'status' => $status,
                    'error' => self::sanitizeError((string) ($planSection['generation_error'] ?? '')),
                    'retryable' => $status !== self::STATUS_COMPLETED,
                ];
            }
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $planSection
     */
    public static function isStaleProcessing(array $planSection): bool
    {
        if (strtolower(trim((string) ($planSection['generation_status'] ?? ''))) !== self::STATUS_PROCESSING) {
            return false;
        }

        $started = trim((string) ($planSection['generation_started_at'] ?? ''));

        if ($started === '') {
            return true;
        }

        try {
            $ts = strtotime($started);

            return $ts !== false && (time() - $ts) > self::STALE_PROCESSING_SECONDS;
        } catch (\Throwable) {
            return true;
        }
    }

    /**
     * @param  array<string, mixed>  $content
     * @return list<string>
     */
    public static function incompleteRequiredSlots(array $content): array
    {
        $missing = [];

        foreach (self::manifest($content) as $row) {
            if ($row['status'] !== self::STATUS_COMPLETED) {
                $missing[] = $row['slot'];
            }
        }

        return $missing;
    }

    /**
     * @param  array<string, mixed>  $content
     */
    public static function canPublishStructureDriven(array $content): bool
    {
        if (! self::usesSectionRecovery($content)) {
            return true;
        }

        if (! array_key_exists('section_generation_status', $content)) {
            return true;
        }

        return self::incompleteRequiredSlots($content) === [];
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    public static function syncSiteGenerationStatus(array $content): array
    {
        if (! self::usesSectionRecovery($content)) {
            return $content;
        }

        $manifest = self::manifest($content);
        $incomplete = array_filter($manifest, fn (array $row): bool => $row['status'] !== self::STATUS_COMPLETED);
        $errors = is_array($content['section_generation_errors'] ?? null) ? $content['section_generation_errors'] : [];

        foreach ($manifest as $row) {
            if ($row['status'] === self::STATUS_FAILED && $row['error'] !== '') {
                $errors[$row['slot']] = $row['error'];
            }
        }

        if ($incomplete === []) {
            $content['section_generation_status'] = 'completed';
            unset($content['section_generation_errors']);
        } else {
            $content['section_generation_status'] = 'partial';
            $content['section_generation_errors'] = $errors;
        }

        return $content;
    }

    public static function sanitizeError(string $message): string
    {
        $message = trim($message);

        if ($message === '') {
            return '';
        }

        $message = preg_replace('/sk-[a-zA-Z0-9_-]{8,}/', '[redacted]', $message) ?? $message;
        $message = preg_replace('/Bearer\s+\S+/i', 'Bearer [redacted]', $message) ?? $message;

        if (strlen($message) > 280) {
            $message = mb_substr($message, 0, 277).'…';
        }

        return $message;
    }

    /**
     * @param  array<string, mixed>  $content
     */
    public static function summaryCounts(array $content): array
    {
        $manifest = self::manifest($content);
        $total = count($manifest);
        $completed = count(array_filter($manifest, fn (array $r): bool => $r['status'] === self::STATUS_COMPLETED));

        return [
            'total' => $total,
            'completed' => $completed,
            'incomplete' => max(0, $total - $completed),
        ];
    }

    /**
     * @param  array<string, mixed>  $content
     */
    public static function sectionTypeForSlot(array $content, string $pageSlug, string $slot): string
    {
        foreach ($content['structure_plan']['pages'] ?? [] as $page) {
            if (! is_array($page) || (string) ($page['slug'] ?? '') !== $pageSlug) {
                continue;
            }

            foreach ($page['sections'] ?? [] as $planSection) {
                if (! is_array($planSection)) {
                    continue;
                }

                if (self::slotForPlanSection($planSection, $pageSlug) === $slot) {
                    return strtolower(trim((string) ($planSection['type'] ?? '')));
                }
            }
        }

        $parts = explode(':', $slot, 3);

        return strtolower(trim($parts[1] ?? ''));
    }
}