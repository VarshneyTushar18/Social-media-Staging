<?php

namespace Modules\AppWebsiteBuilder\Support;

/**
 * Read structure-driven section data for Blade rendering.
 */
final class WebsiteStructuredSections
{
    public static function usesStructureDriven(array $content): bool
    {
        return ($content['structure_driven'] ?? false) === true
            && is_array($content['structured_sections'] ?? null);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function sectionsForPage(array $content, string $pageSlug): array
    {
        if (! self::usesStructureDriven($content)) {
            return [];
        }

        $structured = $content['structured_sections'];

        return is_array($structured[$pageSlug] ?? null)
            ? array_values(array_filter($structured[$pageSlug], fn ($s) => is_array($s)))
            : [];
    }

    /**
     * @return array<string, mixed>
     */
    public static function sectionByType(array $content, string $pageSlug, string $type): array
    {
        $type = strtolower(trim($type));

        foreach (self::sectionsForPage($content, $pageSlug) as $section) {
            if (strtolower((string) ($section['type'] ?? '')) === $type) {
                return $section;
            }
        }

        return [];
    }

    /**
     * @return array<string, mixed>
     */
    public static function sectionBySlot(array $content, string $pageSlug, string $slot): array
    {
        $fromSlots = WebsiteSectionSlots::completedPayloadForSlot($content, $slot);

        if ($fromSlots !== null) {
            return $fromSlots;
        }

        foreach (self::sectionsForPage($content, $pageSlug) as $section) {
            if (WebsiteSectionSlots::sectionMatchesSlot($section, $slot)) {
                return $section;
            }
        }

        return [];
    }

    /**
     * Inject common landing variables from structured home/subpage sections.
     *
     * @param  array<string, mixed>  $content
     * @return array{
     *   hero: array<string, mixed>,
     *   about: array<string, mixed>,
     *   services: array<string, mixed>,
     *   highlights: array<string, mixed>,
     *   faq: array<string, mixed>,
     *   contact: array<string, mixed>,
     *   blog: array<string, mixed>,
     * }
     */
    public static function hydrateLegacyVariables(array $content, string $currentPage): array
    {
        $map = [
            'hero' => [],
            'about' => [],
            'services' => [],
            'highlights' => [],
            'faq' => [],
            'contact' => [],
            'blog' => [],
        ];

        if (! self::usesStructureDriven($content)) {
            return $map;
        }

        $types = ['hero', 'about', 'services', 'highlights', 'faq', 'faqs', 'contact', 'form', 'blog'];

        foreach ($types as $type) {
            $data = self::sectionByType($content, $currentPage, $type);
            if ($data === [] && $type === 'services') {
                $data = self::sectionByType($content, $currentPage, 'details');
            }

            if ($data === []) {
                $data = self::sectionByType($content, WebsiteWizardPagePlan::PAGE_HOME, $type);
            }

            if ($data === []) {
                continue;
            }

            $key = match ($type) {
                'faqs' => 'faq',
                'form' => 'contact',
                'details' => 'services',
                default => $type,
            };

            if (in_array($key, array_keys($map), true)) {
                $map[$key] = $data;
            }
        }

        if ($map['faq'] === [] && $map['services'] !== []) {
            // faqs on services page
            $faqs = self::sectionByType($content, $currentPage, 'faqs');
            if ($faqs !== []) {
                $map['faq'] = $faqs;
            }
        }

        return $map;
    }
}