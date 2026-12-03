<?php

namespace Modules\AppWebsiteBuilder\Support;

use Modules\AdminSettings\Support\OptionStore;

/**
 * Administrator-controlled AI image budgets for structure-driven prompt websites.
 */
final class WebsitePromptImageBudget
{
    public const OPTION_KEY = 'website_builder_prompt_ai_image_budget';

    public const DEFAULT_LIMIT = 6;

    public const LEGACY_LIMIT = 4;

    /** @var list<int> */
    public const ALLOWED_LIMITS = [4, 6, 8, 12];

    public const REASON_BUDGET_EXHAUSTED = 'budget_exhausted';

    public const REASON_INSUFFICIENT_CREDITS = 'insufficient_user_credits';

    public static function isTrackableSlotId(string $slotId): bool
    {
        $slotId = trim($slotId);

        if (in_array($slotId, ['logo', 'hero_background', 'about', 'contact'], true)) {
            return true;
        }

        return str_starts_with($slotId, 'section:');
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function adminSelectOptions(): array
    {
        return array_map(
            static fn (int $limit): array => ['value' => (string) $limit, 'label' => (string) $limit],
            self::ALLOWED_LIMITS,
        );
    }

    public static function adminConfiguredLimit(): int
    {
        $raw = (int) app(OptionStore::class)->get(self::OPTION_KEY, (string) self::DEFAULT_LIMIT);

        return in_array($raw, self::ALLOWED_LIMITS, true) ? $raw : self::DEFAULT_LIMIT;
    }

    /**
     * Existing records without a stored budget use the legacy four-slot pipeline.
     */
    public static function usesLegacyFourSlotMode(array $content): bool
    {
        if (! WebsiteStructuredLandingImages::isStructureDrivenContent($content)) {
            return true;
        }

        if (($content['ai_image_budget_policy'] ?? '') === 'structure_dynamic') {
            return false;
        }

        if (! is_array($content['ai_image_budget'] ?? null)) {
            return true;
        }

        return ($content['ai_image_budget']['legacy_four_slot'] ?? false) === true;
    }

    public static function configuredLimitForContent(array $content): int
    {
        $stored = (int) data_get($content, 'ai_image_budget.configured_limit', 0);

        if ($stored > 0 && in_array($stored, self::ALLOWED_LIMITS, true)) {
            return $stored;
        }

        return self::usesLegacyFourSlotMode($content)
            ? self::LEGACY_LIMIT
            : self::adminConfiguredLimit();
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    public static function prepareGenerationPlan(array $content): array
    {
        if (self::usesLegacyFourSlotMode($content)) {
            $content['ai_image_budget'] = self::legacyBudgetSnapshot($content);

            return $content;
        }

        if (is_array($content['ai_image_budget']['selected_slot_ids'] ?? null)
            && $content['ai_image_budget']['selected_slot_ids'] !== []) {
            $content['ai_image_budget'] = self::refreshBudgetCounters($content, $content['ai_image_budget']);

            return $content;
        }

        $limit = self::adminConfiguredLimit();
        $allCandidates = self::enumerateStructureCandidates($content); // by-ref
        $selection = self::selectByBudget($allCandidates, $limit);

        $content['ai_image_budget'] = [
            'configured_limit' => $limit,
            'generated_count' => self::countSatisfiedSlots($content, $selection['selected_ids']),
            'remaining' => max(0, $limit - self::countSatisfiedSlots($content, $selection['selected_ids'])),
            'selected_slot_ids' => $selection['selected_ids'],
            'excluded_slot_ids' => $selection['excluded'],
            'legacy_four_slot' => false,
        ];

        return $content;
    }

    /**
     * Credits to reserve before first generation (wizard preflight).
     *
     * @param  array<string, mixed>  $wizardContext
     * @param  array{pages?: list<array<string, mixed>>}|null  $structurePlan
     */
    public static function preflightCreditCount(array $wizardContext, ?array $structurePlan = null): int
    {
        $structurePlan = is_array($structurePlan) ? $structurePlan : [];
        $structureDriven = ($structurePlan['pages'] ?? []) !== [];

        $draft = [
            'user_prompt' => (string) ($wizardContext['user_prompt'] ?? 'prompt'),
            'structure_plan' => $structurePlan,
            'structured_sections' => self::skeletonStructuredSectionsFromPlan($structurePlan),
            'requested_pages' => self::pageSlugsFromStructurePlan($structurePlan),
            'structure_driven' => $structureDriven,
            'ai_image_budget_policy' => $structureDriven ? 'structure_dynamic' : null,
            'site_logo_url' => trim((string) ($wizardContext['site_logo_url'] ?? '')),
            'site_name' => trim((string) ($wizardContext['site_name'] ?? '')),
        ];

        if (($wizardContext['site_logo_declined'] ?? false) === true) {
            $draft['site_logo_declined'] = true;
        }

        if (trim((string) ($wizardContext['logo_prompt'] ?? '')) !== '' && $draft['site_logo_url'] === '') {
            unset($draft['site_logo_declined']);
        }

        $draft = self::prepareGenerationPlan($draft);

        return count(self::selectedSlotsNeedingGeneration($draft));
    }

    /**
     * @param  array{pages?: list<array<string, mixed>>}  $structurePlan
     * @return array<string, list<array<string, mixed>>>
     */
    protected static function skeletonStructuredSectionsFromPlan(array $structurePlan): array
    {
        $structured = [];

        foreach ($structurePlan['pages'] ?? [] as $page) {
            if (! is_array($page)) {
                continue;
            }

            $slug = trim((string) ($page['slug'] ?? ''));
            if ($slug === '') {
                continue;
            }

            $sections = [];
            foreach ($page['sections'] ?? [] as $section) {
                if (! is_array($section)) {
                    continue;
                }

                $type = strtolower(trim((string) ($section['type'] ?? '')));
                if ($type === '') {
                    continue;
                }

                $structureSlot = trim((string) ($section['structure_slot'] ?? $section['id'] ?? ''));
                if ($structureSlot === '') {
                    $structureSlot = WebsiteSectionContentSchemas::sectionSlotKey(
                        $slug,
                        $type,
                        (int) ($section['order'] ?? count($sections) + 1),
                    );
                }

                $sections[] = [
                    'type' => $type,
                    'structure_slot' => $structureSlot,
                    'order' => (int) ($section['order'] ?? count($sections) + 1),
                    'image_query' => trim((string) ($section['image_query'] ?? $type)),
                ];
            }

            if ($sections !== []) {
                $structured[$slug] = $sections;
            }
        }

        return $structured;
    }

    /**
     * @param  array{pages?: list<array<string, mixed>>}  $structurePlan
     * @return list<string>
     */
    protected static function pageSlugsFromStructurePlan(array $structurePlan): array
    {
        $slugs = [];

        foreach ($structurePlan['pages'] ?? [] as $page) {
            if (! is_array($page)) {
                continue;
            }

            $slug = trim((string) ($page['slug'] ?? ''));
            if ($slug !== '') {
                $slugs[] = $slug;
            }
        }

        return $slugs;
    }

    /**
     * @param  array<string, mixed>  $content
     * @return list<string>
     */
    public static function selectedSlotIds(array $content): array
    {
        if (self::usesLegacyFourSlotMode($content)) {
            return ['logo', 'hero_background', 'about', 'contact'];
        }

        $ids = data_get($content, 'ai_image_budget.selected_slot_ids');

        return is_array($ids) ? array_values(array_map('strval', $ids)) : [];
    }

    /**
     * @param  array<string, mixed>  $content
     */
    public static function slotIsSelected(array $content, string $slotId): bool
    {
        return in_array($slotId, self::selectedSlotIds($content), true);
    }

    /**
     * @param  array<string, mixed>  $content
     * @return list<string>
     */
    public static function missingSelectedSlotIds(array $content): array
    {
        $missing = [];

        foreach (self::selectedSlotIds($content) as $slotId) {
            if (WebsitePromptImageSlots::slotNeedsGeneration($content, $slotId)) {
                $missing[] = $slotId;
            }
        }

        return $missing;
    }

    /**
     * @param  array<string, mixed>  $content
     * @return list<string>
     */
    public static function selectedSlotsNeedingGeneration(array $content): array
    {
        return self::missingSelectedSlotIds($content);
    }

    /**
     * @param  array<string, mixed>  $content
     */
    public static function refreshBudgetMetadata(array $content): array
    {
        if (! is_array($content['ai_image_budget'] ?? null)) {
            return $content;
        }

        $content['ai_image_budget'] = self::refreshBudgetCounters($content, $content['ai_image_budget']);

        return $content;
    }

    /**
     * @param  array<string, mixed>  $budget
     * @return array<string, mixed>
     */
    protected static function refreshBudgetCounters(array $content, array $budget): array
    {
        $selected = is_array($budget['selected_slot_ids'] ?? null)
            ? array_values(array_map('strval', $budget['selected_slot_ids']))
            : [];
        $limit = (int) ($budget['configured_limit'] ?? self::configuredLimitForContent($content));
        $generated = self::countSatisfiedSlots($content, $selected);

        $budget['selected_slot_ids'] = $selected;
        $budget['configured_limit'] = $limit;
        $budget['generated_count'] = $generated;
        $budget['remaining'] = max(0, $limit - $generated);

        return $budget;
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    protected static function legacyBudgetSnapshot(array $content): array
    {
        $legacyIds = ['logo', 'hero_background', 'about', 'contact'];
        $generated = self::countSatisfiedSlots($content, $legacyIds);

        return [
            'configured_limit' => self::LEGACY_LIMIT,
            'generated_count' => $generated,
            'remaining' => max(0, self::LEGACY_LIMIT - $generated),
            'selected_slot_ids' => $legacyIds,
            'excluded_slot_ids' => [],
            'legacy_four_slot' => true,
        ];
    }

    /**
     * @param  list<string>  $slotIds
     */
    protected static function countSatisfiedSlots(array $content, array $slotIds): int
    {
        $count = 0;

        foreach ($slotIds as $slotId) {
            if (! WebsitePromptImageSlots::slotNeedsGeneration($content, $slotId)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * @param  array<string, mixed>  $content
     * @return list<array<string, mixed>>
     */
    protected static function enumerateStructureCandidates(array &$content): array
    {
        return WebsitePromptImageSlots::structureCandidateSlots($content);
    }

    /**
     * @param  list<array<string, mixed>>  $candidates
     * @return array{selected_ids: list<string>, excluded: list<array{id: string, reason: string}>}
     */
    protected static function selectByBudget(array $candidates, int $limit): array
    {
        usort($candidates, static function (array $a, array $b): int {
            $priority = ((int) ($a['priority'] ?? 9999)) <=> ((int) ($b['priority'] ?? 9999));

            if ($priority !== 0) {
                return $priority;
            }

            return strcmp((string) ($a['id'] ?? ''), (string) ($b['id'] ?? ''));
        });

        /** @var list<string> $selected */
        $selected = [];
        /** @var list<array{id: string, reason: string}> $excluded */
        $excluded = [];

        foreach ($candidates as $candidate) {
            $id = (string) ($candidate['id'] ?? '');

            if ($id === '') {
                continue;
            }

            if (count($selected) < $limit) {
                $selected[] = $id;

                continue;
            }

            $excluded[] = [
                'id' => $id,
                'reason' => self::REASON_BUDGET_EXHAUSTED,
            ];
        }

        return ['selected_ids' => $selected, 'excluded' => $excluded];
    }
}