<?php

namespace Modules\AppWebsiteBuilder\Support;

/**
 * Allow-listed typography moods for design diversity (render + generation hints).
 */
final class WebsiteTypographyMood
{
    /**
     * Preferred font_pair ids per mood (must exist in WebsiteFontPairs).
     *
     * @var array<string, list<string>>
     */
    public const FONT_PAIRS_BY_MOOD = [
        'neutral-sans' => ['inter'],
        'condensed-bold' => ['bold', 'tech', 'inter'],
        'editorial-serif' => ['editorial', 'elegant'],
        'friendly-rounded' => ['friendly', 'inter'],
        'tech-mono' => ['tech', 'inter', 'bold'],
        'elegant-display' => ['elegant', 'editorial'],
    ];

    public static function allowedMoods(): array
    {
        return WebsiteDesignIntent::allowedTypographyMoods();
    }

    public static function sanitizeMood(string $raw): string
    {
        $mood = strtolower(trim($raw));

        return in_array($mood, self::allowedMoods(), true) ? $mood : '';
    }

    /**
     * @param  array<string, mixed>  $content
     */
    public static function effectiveMoodFromContent(array $content): string
    {
        if (! is_array($content['design_intent'] ?? null)) {
            return '';
        }

        $intent = WebsiteDesignIntent::normalizeDesignIntent($content['design_intent']);

        return self::sanitizeMood((string) ($intent['typography_mood'] ?? ''));
    }

    /**
     * @return list<string>
     */
    public static function recommendedFontPairs(string $mood): array
    {
        $mood = self::sanitizeMood($mood);

        return self::FONT_PAIRS_BY_MOOD[$mood] ?? [];
    }

    /**
     * Pick a font_pair that fits skin allow-list and typography mood (generation-time only).
     *
     * @param  list<string>  $skinAllowedPairs
     */
    public static function harmonizeFontPair(string $mood, string $currentPair, array $skinAllowedPairs, string $varietySeed): string
    {
        $mood = self::sanitizeMood($mood);
        if ($mood === '') {
            return WebsiteFontPairs::sanitizeId($currentPair);
        }

        $current = WebsiteFontPairs::sanitizeId($currentPair);
        $moodPairs = self::recommendedFontPairs($mood);
        $skinAllowed = array_values(array_filter(array_map(
            fn (string $id) => WebsiteFontPairs::sanitizeId($id),
            $skinAllowedPairs,
        )));

        if ($skinAllowed === []) {
            $skinAllowed = WebsiteFontPairs::allowedIds();
        }

        $candidates = array_values(array_unique(array_filter(
            array_intersect($moodPairs, $skinAllowed),
        )));

        if ($candidates === []) {
            $candidates = $moodPairs !== [] ? $moodPairs : $skinAllowed;
        }

        if ($current !== '' && in_array($current, $candidates, true)) {
            return $current;
        }

        return WebsiteAiStyleCompatibility::pickAmong(
            $candidates !== [] ? $candidates : [WebsiteFontPairs::DEFAULT_PAIR],
            $varietySeed,
            'typography_mood_'.$mood,
        );
    }

    /**
     * CSS custom properties layered on v2 theme tokens (diversity render only).
     *
     * @return array<string, string>
     */
    public static function cssVariablesForMood(string $mood): array
    {
        $mood = self::sanitizeMood($mood);
        if ($mood === '') {
            return [];
        }

        $tokens = self::tokenPreset($mood);

        $out = [];
        foreach ($tokens as $key => $value) {
            $out['--lp-type-'.$key] = (string) $value;
        }

        return $out;
    }

    /**
     * @return array<string, string>
     */
    private static function tokenPreset(string $mood): array
    {
        return match ($mood) {
            'condensed-bold' => [
                'h1-size' => 'clamp(2.15rem, 5vw + 0.5rem, 3.5rem)',
                'h1-weight' => '800',
                'h1-tracking' => '-0.04em',
                'h1-leading' => '1.05',
                'h2-weight' => '800',
                'h2-tracking' => '-0.03em',
                'body-leading' => '1.55',
                'body-max' => '62ch',
                'nav-tracking' => '-0.01em',
                'eyebrow-tracking' => '0.12em',
            ],
            'editorial-serif' => [
                'h1-size' => 'clamp(2.25rem, 4.2vw + 0.6rem, 3.35rem)',
                'h1-weight' => '700',
                'h1-tracking' => '-0.015em',
                'h1-leading' => '1.06',
                'h2-weight' => '600',
                'h2-tracking' => '0.01em',
                'body-leading' => '1.68',
                'body-max' => '60ch',
                'nav-tracking' => '0.02em',
                'eyebrow-tracking' => '0.18em',
            ],
            'neutral-sans' => [
                'h1-size' => 'clamp(2rem, 4.5vw + 0.75rem, 3.25rem)',
                'h1-weight' => '700',
                'h1-tracking' => '-0.02em',
                'h1-leading' => '1.12',
                'h2-weight' => '700',
                'h2-tracking' => '-0.02em',
                'body-leading' => '1.6',
                'body-max' => '65ch',
                'nav-tracking' => '0',
                'eyebrow-tracking' => '0.14em',
            ],
            'friendly-rounded' => [
                'h1-size' => 'clamp(2.05rem, 4.2vw + 0.7rem, 3.15rem)',
                'h1-weight' => '700',
                'h1-tracking' => '-0.01em',
                'h1-leading' => '1.14',
                'h2-weight' => '700',
                'h2-tracking' => '-0.01em',
                'body-leading' => '1.65',
                'body-max' => '64ch',
                'nav-tracking' => '0.01em',
                'eyebrow-tracking' => '0.1em',
                'cta-tracking' => '0.02em',
            ],
            'tech-mono' => [
                'h1-size' => 'clamp(1.95rem, 4vw + 0.65rem, 3rem)',
                'h1-weight' => '700',
                'h1-tracking' => '-0.03em',
                'h1-leading' => '1.1',
                'h2-weight' => '600',
                'h2-tracking' => '-0.02em',
                'body-leading' => '1.58',
                'body-max' => '68ch',
                'nav-tracking' => '0.04em',
                'eyebrow-tracking' => '0.16em',
                'meta-font' => 'ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace',
            ],
            'elegant-display' => [
                'h1-size' => 'clamp(2.2rem, 3.8vw + 0.65rem, 3.4rem)',
                'h1-weight' => '600',
                'h1-tracking' => '-0.025em',
                'h1-leading' => '1.08',
                'h2-weight' => '500',
                'h2-tracking' => '-0.015em',
                'body-leading' => '1.72',
                'body-max' => '58ch',
                'nav-tracking' => '0.06em',
                'eyebrow-tracking' => '0.22em',
            ],
            default => [],
        };
    }
}