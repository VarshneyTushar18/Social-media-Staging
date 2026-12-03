<?php

namespace Modules\AppWebsiteBuilder\Support;

class WebsiteSectionBackground
{
    /**
     * Global section surface strategy for prompt sites.
     *
     * @return list<string>
     */
    public static function allowedModes(): array
    {
        return ['default', 'alternate', 'brand', 'muted', 'dark'];
    }

    /**
     * Per-section tone overrides (not including alternate).
     *
     * @return list<string>
     */
    public static function allowedSectionTones(): array
    {
        return ['default', 'brand', 'muted', 'dark'];
    }

    public static function sanitizeMode(string $mode): string
    {
        $mode = strtolower(trim($mode));

        return in_array($mode, self::allowedModes(), true) ? $mode : 'default';
    }

    /**
     * @param  array<string, mixed>  $map
     * @return array<string, string>
     */
    public static function sanitizePerSectionMap(array $map): array
    {
        $clean = [];

        foreach ($map as $sectionKey => $tone) {
            if (! is_string($sectionKey)) {
                continue;
            }

            $sectionKey = strtolower(trim($sectionKey));
            $tone = strtolower(trim((string) $tone));

            if ($sectionKey === '' || ! in_array($tone, self::allowedSectionTones(), true)) {
                continue;
            }

            $clean[$sectionKey] = $tone;
        }

        return $clean;
    }

    /**
     * CSS classes for a rendered body section on prompt sites. Empty string preserves legacy styling.
     *
     * @param  array<string, mixed>  $layout
     */
    public static function classesFor(string $sectionKey, int $renderIndex, array $layout): string
    {
        $mode = strtolower(trim((string) ($layout['section_background'] ?? '')));

        if ($mode === '' || ! in_array($mode, self::allowedModes(), true)) {
            return '';
        }

        $sectionKey = strtolower(trim($sectionKey));
        $perSection = is_array($layout['section_backgrounds'] ?? null)
            ? self::sanitizePerSectionMap($layout['section_backgrounds'])
            : [];

        $tone = $perSection[$sectionKey] ?? self::toneForMode($mode, $renderIndex);

        if ($sectionKey === 'contact' && ($layout['contact'] ?? '') === 'gradient') {
            return 'lp-section-bg-transparent';
        }

        return match ($tone) {
            'brand' => 'lp-section-bg-brand',
            'muted' => 'lp-section-bg-muted',
            'dark' => 'lp-section-bg-dark lp-section-bg-invert',
            default => 'lp-section-bg-default',
        };
    }

    protected static function toneForMode(string $mode, int $renderIndex): string
    {
        return match ($mode) {
            'alternate' => ($renderIndex % 2) === 0 ? 'default' : 'muted',
            'brand' => 'brand',
            'muted' => 'muted',
            'dark' => 'dark',
            default => 'default',
        };
    }

    /**
     * Industry-based section band mode (PHP fallback — after AI and explicit user choices).
     */
    public static function recommendedModeForIndustry(?string $industry, string $varietyBlob): ?string
    {
        if ($industry === null || $industry === '') {
            return null;
        }

        $mode = match ($industry) {
            WebsitePromptIndustry::HEALTHCARE => self::pickIndustryMode(['default', 'muted'], $varietyBlob.'|bg'),
            WebsitePromptIndustry::EDUCATION => 'alternate',
            WebsitePromptIndustry::PROFESSIONAL => 'alternate',
            WebsitePromptIndustry::RESTAURANT => 'alternate',
            WebsitePromptIndustry::CONSTRUCTION => 'muted',
            WebsitePromptIndustry::SAAS => self::pickIndustryMode(['alternate', 'brand'], $varietyBlob.'|bg'),
            WebsitePromptIndustry::ECOMMERCE => 'alternate',
            WebsitePromptIndustry::AGENCY => 'brand',
            WebsitePromptIndustry::LUXURY => self::pickIndustryMode(['brand', 'default'], $varietyBlob.'|bg'),
            WebsitePromptIndustry::SPA_WELLNESS => 'muted',
            default => null,
        };

        if ($mode === null) {
            return null;
        }

        return in_array($mode, self::allowedModes(), true) ? $mode : null;
    }

    /**
     * @param  list<string>  $options
     */
    protected static function pickIndustryMode(array $options, string $seed): string
    {
        if ($options === []) {
            return 'default';
        }

        return $options[abs(crc32($seed)) % count($options)];
    }
}