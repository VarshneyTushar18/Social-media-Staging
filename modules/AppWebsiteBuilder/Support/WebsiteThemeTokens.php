<?php

namespace Modules\AppWebsiteBuilder\Support;

class WebsiteThemeTokens
{
    public const TOKEN_KEYS = [
        'brand_primary',
        'brand_secondary',
        'accent',
        'background',
        'surface',
        'heading',
        'text',
        'border',
        'link',
        'link_hover',
        'btn_primary',
        'btn_primary_text',
        'btn_secondary',
        'btn_secondary_text',
        'btn_hover',
        'btn_active',
    ];

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    public static function freezeOnContent(array $content): array
    {
        if (! self::shouldManagePalette($content)) {
            return $content;
        }

        return self::writeFrozenTokens($content);
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    public static function refreezeOnContent(array $content): array
    {
        if (! self::shouldManagePalette($content)) {
            return $content;
        }

        return self::writeFrozenTokens($content, true);
    }

    /**
     * @param  array<string, mixed>  $theme
     * @return array<string, string>
     */
    public static function cssVariablesFromTheme(array $theme, string $brandPrimary): array
    {
        $tokens = is_array($theme['tokens'] ?? null) ? $theme['tokens'] : [];
        if (self::isComplete($tokens)) {
            return self::tokensToCssVariables(self::normalizeTokens($tokens));
        }

        $brandPrimary = WebsiteLandingAssets::sanitizeHexPublic($brandPrimary, WebsiteBrandPalette::DEFAULT_PRIMARY);
        $secondary = WebsiteLandingAssets::sanitizeHexPublic(
            (string) ($theme['brand_secondary'] ?? ''),
            WebsiteAiTheme::shiftHexPublic($brandPrimary),
        );
        $built = self::build($brandPrimary, $secondary, $theme);

        return self::tokensToCssVariables($built);
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, string>
     */
    public static function cssVariablesForContent(array $content): array
    {
        $brand = WebsiteLandingAssets::sanitizeHexPublic(
            (string) ($content['brand_primary'] ?? ''),
            WebsiteBrandPalette::DEFAULT_PRIMARY,
        );
        $theme = is_array($content['theme'] ?? null) ? $content['theme'] : [];

        return self::cssVariablesFromTheme($theme, $brand);
    }

    /**
     * @param  array<string, mixed>  $tokens
     */
    public static function isComplete(array $tokens): bool
    {
        if ($tokens === []) {
            return false;
        }

        foreach (self::TOKEN_KEYS as $key) {
            $value = trim((string) ($tokens[$key] ?? ''));
            if ($value === '' || WebsiteLandingAssets::sanitizeHexPublic($value, '') === '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array<string, string>
     */
    public static function build(string $brandPrimary, string $brandSecondary, array $theme): array
    {
        $brandPrimary = WebsiteLandingAssets::sanitizeHexPublic($brandPrimary, WebsiteBrandPalette::DEFAULT_PRIMARY);
        $brandSecondary = WebsiteLandingAssets::sanitizeHexPublic(
            $brandSecondary,
            WebsiteAiTheme::shiftHexPublic($brandPrimary),
        );

        $surface = strtolower(trim((string) ($theme['surface'] ?? 'light')));
        $palette = self::surfacePalette($surface);

        $accent = self::mixHex($brandPrimary, 65, $brandSecondary, 35);
        $btnHover = self::adjustBrightness($brandPrimary, -0.12);
        $btnActive = self::adjustBrightness($brandPrimary, -0.2);
        $linkHover = self::adjustBrightness($brandPrimary, -0.08);

        $btnPrimaryText = self::contrastingTextColor($brandPrimary);
        $btnSecondary = $palette['surface'];
        $btnSecondaryText = $brandPrimary;

        return self::normalizeTokens([
            'brand_primary' => $brandPrimary,
            'brand_secondary' => $brandSecondary,
            'accent' => $accent,
            'background' => $palette['background'],
            'surface' => $palette['surface'],
            'heading' => $palette['heading'],
            'text' => $palette['text'],
            'border' => $palette['border'],
            'link' => $brandPrimary,
            'link_hover' => $linkHover,
            'btn_primary' => $brandPrimary,
            'btn_primary_text' => $btnPrimaryText,
            'btn_secondary' => $btnSecondary,
            'btn_secondary_text' => $btnSecondaryText,
            'btn_hover' => $btnHover,
            'btn_active' => $btnActive,
        ]);
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    protected static function writeFrozenTokens(array $content, bool $force = false): array
    {
        $theme = is_array($content['theme'] ?? null) ? $content['theme'] : [];
        $existing = is_array($theme['tokens'] ?? null) ? $theme['tokens'] : [];

        if (! $force && ($theme['palette_locked'] ?? false) === true && self::isComplete($existing)) {
            return $content;
        }

        $brandPrimary = WebsiteLandingAssets::sanitizeHexPublic(
            (string) ($content['brand_primary'] ?? ''),
            WebsiteBrandPalette::DEFAULT_PRIMARY,
        );
        $brandSecondary = WebsiteLandingAssets::sanitizeHexPublic(
            (string) ($theme['brand_secondary'] ?? ''),
            WebsiteAiTheme::shiftHexPublic($brandPrimary),
        );

        $tokens = self::build($brandPrimary, $brandSecondary, $theme);
        $theme['tokens'] = $tokens;
        $theme['palette_locked'] = true;
        $theme['brand_secondary'] = $tokens['brand_secondary'];

        $content['theme'] = $theme;
        $content['brand_primary'] = $tokens['brand_primary'];

        return $content;
    }

    /**
     * @param  array<string, mixed>  $content
     */
    protected static function shouldManagePalette(array $content): bool
    {
        if (($content['source'] ?? '') === 'template' && filled($content['template_id'] ?? null)) {
            return false;
        }

        return ($content['generation_mode'] ?? '') === 'prompt'
            || filled($content['user_prompt'] ?? null)
            || ($content['structure_driven'] ?? false) === true;
    }

    /**
     * @return array{background: string, surface: string, heading: string, text: string, border: string}
     */
    protected static function surfacePalette(string $surface): array
    {
        return match ($surface) {
            'dark' => [
                'background' => '#0f172a',
                'surface' => '#1e293b',
                'heading' => '#f8fafc',
                'text' => '#cbd5e1',
                'border' => '#334155',
            ],
            'warm' => [
                'background' => '#fffbeb',
                'surface' => '#fff7ed',
                'heading' => '#1c1917',
                'text' => '#57534e',
                'border' => '#fde68a',
            ],
            'cool' => [
                'background' => '#f0f9ff',
                'surface' => '#e0f2fe',
                'heading' => '#0c4a6e',
                'text' => '#475569',
                'border' => '#bae6fd',
            ],
            default => [
                'background' => '#ffffff',
                'surface' => '#f8fafc',
                'heading' => '#0f172a',
                'text' => '#475569',
                'border' => '#e2e8f0',
            ],
        };
    }

    /**
     * @param  array<string, mixed>  $tokens
     * @return array<string, string>
     */
    protected static function normalizeTokens(array $tokens): array
    {
        $normalized = [];
        foreach (self::TOKEN_KEYS as $key) {
            $fallback = $key === 'brand_primary'
                ? WebsiteBrandPalette::DEFAULT_PRIMARY
                : '#0f172a';
            $normalized[$key] = WebsiteLandingAssets::sanitizeHexPublic((string) ($tokens[$key] ?? ''), $fallback);
        }

        return $normalized;
    }

    /**
     * @param  array<string, string>  $tokens
     * @return array<string, string>
     */
    protected static function tokensToCssVariables(array $tokens): array
    {
        return [
            '--lp-brand' => $tokens['brand_primary'],
            '--lp-brand-secondary' => $tokens['brand_secondary'],
            '--lp-accent' => $tokens['accent'],
            '--lp-bg' => $tokens['background'],
            '--lp-surface' => $tokens['surface'],
            '--lp-heading' => $tokens['heading'],
            '--lp-text' => $tokens['text'],
            '--lp-border' => $tokens['border'],
            '--lp-link' => $tokens['link'],
            '--lp-link-hover' => $tokens['link_hover'],
            '--lp-btn-primary' => $tokens['btn_primary'],
            '--lp-btn-primary-text' => $tokens['btn_primary_text'],
            '--lp-btn-secondary' => $tokens['btn_secondary'],
            '--lp-btn-secondary-text' => $tokens['btn_secondary_text'],
            '--lp-btn-hover' => $tokens['btn_hover'],
            '--lp-btn-active' => $tokens['btn_active'],
        ];
    }

    protected static function contrastingTextColor(string $backgroundHex): string
    {
        return self::relativeLuminance($backgroundHex) > 0.55 ? '#0f172a' : '#ffffff';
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

    protected static function adjustBrightness(string $hex, float $delta): string
    {
        $hex = WebsiteLandingAssets::sanitizeHexPublic($hex, WebsiteBrandPalette::DEFAULT_PRIMARY);
        $raw = ltrim($hex, '#');
        if (strlen($raw) !== 6) {
            return $hex;
        }

        $factor = max(0.0, min(1.0, 1.0 + $delta));
        $r = max(0, min(255, (int) round(hexdec(substr($raw, 0, 2)) * $factor)));
        $g = max(0, min(255, (int) round(hexdec(substr($raw, 2, 2)) * $factor)));
        $b = max(0, min(255, (int) round(hexdec(substr($raw, 4, 2)) * $factor)));

        return sprintf('#%02x%02x%02x', $r, $g, $b);
    }

    protected static function mixHex(string $left, int $leftPercent, string $right, int $rightPercent): string
    {
        $left = ltrim(WebsiteLandingAssets::sanitizeHexPublic($left, WebsiteBrandPalette::DEFAULT_PRIMARY), '#');
        $right = ltrim(WebsiteLandingAssets::sanitizeHexPublic($right, '#1e293b'), '#');
        if (strlen($left) !== 6 || strlen($right) !== 6) {
            return '#'.($left !== '' ? $left : $right);
        }

        $total = max(1, $leftPercent + $rightPercent);
        $components = [];
        for ($i = 0; $i < 3; $i++) {
            $offset = $i * 2;
            $lv = hexdec(substr($left, $offset, 2));
            $rv = hexdec(substr($right, $offset, 2));
            $components[] = max(0, min(255, (int) round(($lv * $leftPercent + $rv * $rightPercent) / $total)));
        }

        return sprintf('#%02x%02x%02x', $components[0], $components[1], $components[2]);
    }
}