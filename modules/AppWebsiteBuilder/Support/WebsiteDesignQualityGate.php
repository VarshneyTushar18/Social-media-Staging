<?php

namespace Modules\AppWebsiteBuilder\Support;

use Illuminate\Support\Facades\Log;

/**
 * V2-only quality fixes on frozen tokens and generated section copy metadata.
 */
final class WebsiteDesignQualityGate
{
    public const HERO_HEADLINE_COMPACT_CHARS = 72;

    public const MIN_CONTRAST_BODY = 4.5;

    public const MIN_CONTRAST_HEADING = 3.0;

    /**
     * Run after freezeOnContent while shell is built.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public static function applyTokenContrast(array $payload): array
    {
        if ((int) ($payload['design_version'] ?? 0) !== 2) {
            return $payload;
        }

        $theme = is_array($payload['theme'] ?? null) ? $payload['theme'] : [];
        $tokens = is_array($theme['tokens'] ?? null) ? $theme['tokens'] : [];

        if (! WebsiteThemeTokens::isComplete($tokens)) {
            return $payload;
        }

        /** @var list<string> $fixes */
        $fixes = is_array($theme['quality_fixes'] ?? null) ? $theme['quality_fixes'] : [];

        $background = (string) $tokens['background'];
        $pairs = [
            'text' => [self::MIN_CONTRAST_BODY, (string) $tokens['text']],
            'heading' => [self::MIN_CONTRAST_HEADING, (string) $tokens['heading']],
            'btn_primary_text' => [self::MIN_CONTRAST_BODY, (string) $tokens['btn_primary_text'], (string) $tokens['btn_primary']],
            'link' => [self::MIN_CONTRAST_BODY, (string) $tokens['link'], $background],
        ];

        foreach ($pairs as $key => $definition) {
            [$min, $foreground] = $definition;
            $against = $definition[2] ?? $background;

            if (self::contrastRatio($foreground, $against) >= $min) {
                continue;
            }

            $safe = self::pickContrastingForeground($against, $min);
            $before = $foreground;
            $tokens[$key] = $safe;

            if ($key === 'btn_primary_text') {
                $tokens['btn_primary_text'] = $safe;
            }

            $fixes[] = 'contrast:'.$key.':'.$before.'->'.$safe;
        }

        if ($fixes !== []) {
            $theme['tokens'] = $tokens;
            $theme['quality_fixes'] = array_values($fixes);
            $payload['theme'] = $theme;

            if (isset($tokens['brand_primary'])) {
                $payload['brand_primary'] = (string) $tokens['brand_primary'];
            }

            Log::warning('Website design quality gate adjusted color tokens.', [
                'fixes' => $fixes,
            ]);
        }

        return $payload;
    }

    /**
     * After full content generation (sections present).
     *
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    public static function applyContentQuality(array $content): array
    {
        if ((int) ($content['design_version'] ?? 0) !== 2) {
            return $content;
        }

        $theme = is_array($content['theme'] ?? null) ? $content['theme'] : [];
        /** @var list<string> $fixes */
        $fixes = is_array($theme['quality_fixes'] ?? null) ? $theme['quality_fixes'] : [];

        $siteName = trim((string) ($content['site_name'] ?? __('Business')));

        $heroHeadline = trim((string) self::heroHeadlineFromContent($content));
        if ($heroHeadline === '') {
            $heroHeadline = (string) __('Welcome to :name', ['name' => $siteName]);
            $content = self::upsertSectionField($content, WebsiteWizardPagePlan::PAGE_HOME, 'hero', 'headline', $heroHeadline);
            $fixes[] = 'hero:headline:empty->fallback';
        }

        if (mb_strlen($heroHeadline) > self::HERO_HEADLINE_COMPACT_CHARS) {
            $content['hero_headline_density'] = 'compact';
            $fixes[] = 'hero:headline:length->compact_css';
        } else {
            unset($content['hero_headline_density']);
        }

        $fallbacks = self::sectionHeadlineFallbacks($siteName);

        foreach (['structured_sections', 'sections'] as $treeKey) {
            if (! is_array($content[$treeKey] ?? null)) {
                continue;
            }

            foreach ($content[$treeKey] as $pageKey => $sections) {
                if (! is_array($sections)) {
                    continue;
                }

                foreach ($sections as $index => $section) {
                    if (! is_array($section)) {
                        continue;
                    }

                    $type = strtolower(trim((string) ($section['type'] ?? '')));
                    $headline = trim((string) ($section['headline'] ?? ''));

                    if ($headline !== '' || $type === '') {
                        continue;
                    }

                    $fallback = $fallbacks[$type] ?? null;
                    if ($fallback === null) {
                        continue;
                    }

                    $content[$treeKey][$pageKey][$index]['headline'] = $fallback;
                    $fixes[] = 'section:'.$pageKey.':'.$type.':headline:empty->fallback';
                }
            }
        }

        $existing = is_array($theme['quality_fixes'] ?? null) ? $theme['quality_fixes'] : [];
        $merged = array_values(array_unique(array_merge($existing, $fixes)));

        if ($merged !== $existing) {
            $theme['quality_fixes'] = $merged;
            $content['theme'] = $theme;

            Log::warning('Website design quality gate adjusted content quality.', [
                'fixes' => $merged,
            ]);
        }

        return $content;
    }

    public static function contrastRatio(string $foregroundHex, string $backgroundHex): float
    {
        $l1 = self::relativeLuminance($foregroundHex);
        $l2 = self::relativeLuminance($backgroundHex);
        $lighter = max($l1, $l2);
        $darker = min($l1, $l2);

        return ($lighter + 0.05) / ($darker + 0.05);
    }

    protected static function pickContrastingForeground(string $backgroundHex, float $minRatio): string
    {
        foreach (['#f8fafc', '#0f172a', '#ffffff', '#1e293b'] as $candidate) {
            if (self::contrastRatio($candidate, $backgroundHex) >= $minRatio) {
                return $candidate;
            }
        }

        return self::relativeLuminance($backgroundHex) > 0.55 ? '#0f172a' : '#f8fafc';
    }

    protected static function relativeLuminance(string $hex): float
    {
        $hex = ltrim(WebsiteLandingAssets::sanitizeHexPublic($hex, '#000000'), '#');
        if (strlen($hex) !== 6) {
            return 0.0;
        }

        $channels = [];
        foreach (str_split($hex, 2) as $pair) {
            $linear = hexdec($pair) / 255;
            $channels[] = $linear <= 0.03928
                ? $linear / 12.92
                : (($linear + 0.055) / 1.055) ** 2.4;
        }

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }

    /**
     * @return array<string, string>
     */
    protected static function heroHeadlineFromContent(array $content): string
    {
        $page = WebsiteWizardPagePlan::PAGE_HOME;

        foreach (['structured_sections', 'sections'] as $treeKey) {
            if (! is_array($content[$treeKey][$page] ?? null)) {
                continue;
            }

            foreach ($content[$treeKey][$page] as $section) {
                if (! is_array($section)) {
                    continue;
                }

                if (strtolower((string) ($section['type'] ?? '')) !== 'hero') {
                    continue;
                }

                return (string) ($section['headline'] ?? '');
            }
        }

        return (string) ($content['hero_headline'] ?? '');
    }

    /**
     * @return array<string, string>
     */
    protected static function sectionHeadlineFallbacks(string $siteName): array
    {
        return [
            'about' => (string) __('About us'),
            'services' => (string) __('Our services'),
            'highlights' => (string) __('Why choose us'),
            'faq' => (string) __('Frequently asked questions'),
            'faqs' => (string) __('Frequently asked questions'),
            'contact' => (string) __('Contact us'),
            'hero' => (string) __('Welcome to :name', ['name' => $siteName]),
            'cta' => (string) __('Ready to get started?'),
        ];
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    protected static function upsertSectionField(array $content, string $page, string $type, string $field, string $value): array
    {
        foreach (['structured_sections', 'sections'] as $treeKey) {
            if (! is_array($content[$treeKey][$page] ?? null)) {
                continue;
            }

            foreach ($content[$treeKey][$page] as $index => $section) {
                if (! is_array($section)) {
                    continue;
                }

                if (strtolower((string) ($section['type'] ?? '')) !== $type) {
                    continue;
                }

                $content[$treeKey][$page][$index][$field] = $value;
            }
        }

        return $content;
    }
}