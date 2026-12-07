<?php

namespace Modules\AppWebsiteBuilder\Support;

/**
 * Normalizes AI design_intent / compositions from the global shell and stores fingerprints.
 */
final class WebsiteDesignIntent
{
    /**
     * @return list<string>
     */
    public static function allowedCompositionProfiles(): array
    {
        return [
            'editorial',
            'immersive',
            'minimal',
            'bento',
            'asymmetric',
            'corporate',
            'playful',
            'cinematic',
        ];
    }

    /**
     * @return list<string>
     */
    public static function allowedTypographyMoods(): array
    {
        return [
            'condensed-bold',
            'editorial-serif',
            'neutral-sans',
            'friendly-rounded',
            'tech-mono',
            'elegant-display',
        ];
    }

    /**
     * Section keys that compositions may mirror (subset of layout variants).
     *
     * @return list<string>
     */
    public static function compositionSectionKeys(): array
    {
        return ['nav', 'hero', 'about', 'services', 'highlights', 'faq', 'contact'];
    }

    /**
     * @return list<string>
     */
    public static function allowedCompositionValues(string $sectionKey): array
    {
        $variants = WebsiteAiLayout::allowedVariants(true);

        return $variants[$sectionKey] ?? [];
    }

    /**
     * @param  array<string, mixed>  $shell
     * @param  array<string, mixed>  $layoutInput
     * @return array{
     *     design_intent: array<string, mixed>,
     *     compositions: array<string, mixed>,
     *     layout_input: array<string, mixed>,
     *     design_fingerprint: string,
     * }
     */
    public static function normalizeFromShell(array $shell, array $layoutInput): array
    {
        $layoutInput = is_array($layoutInput) ? $layoutInput : [];
        $rawIntent = is_array($shell['design_intent'] ?? null) ? $shell['design_intent'] : [];
        $rawCompositions = is_array($shell['compositions'] ?? null) ? $shell['compositions'] : [];

        $designIntent = self::normalizeDesignIntent($rawIntent);
        $compositions = self::normalizeCompositions($rawCompositions);
        $layoutInput = self::mergeCompositionsIntoLayoutInput($layoutInput, $compositions);
        $fingerprint = self::fingerprint($designIntent, $compositions, $layoutInput);

        return [
            'design_intent' => $designIntent,
            'compositions' => $compositions,
            'layout_input' => $layoutInput,
            'design_fingerprint' => $fingerprint,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array{
     *     design_intent: array<string, mixed>,
     *     compositions: array<string, mixed>,
     *     layout_input: array<string, mixed>,
     *     design_fingerprint: string,
     * }  $normalized
     * @return array<string, mixed>
     */
    public static function attachToPayload(array $payload, array $normalized): array
    {
        $payload['design_intent'] = $normalized['design_intent'];
        $payload['compositions'] = $normalized['compositions'];
        $payload['design_fingerprint'] = $normalized['design_fingerprint'];

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $intent
     * @return array<string, mixed>
     */
    public static function normalizeDesignIntent(array $intent): array
    {
        $out = [];

        $visual = trim((string) ($intent['visual_direction'] ?? ''));
        if ($visual !== '') {
            $out['visual_direction'] = mb_substr($visual, 0, 2000);
        }

        $profile = strtolower(trim((string) ($intent['composition_profile'] ?? '')));
        if ($profile !== '' && in_array($profile, self::allowedCompositionProfiles(), true)) {
            $out['composition_profile'] = $profile;
        }

        $typography = strtolower(trim((string) ($intent['typography_mood'] ?? '')));
        if ($typography !== '' && in_array($typography, self::allowedTypographyMoods(), true)) {
            $out['typography_mood'] = $typography;
        }

        $colorStory = trim((string) ($intent['color_story'] ?? ''));
        if ($colorStory !== '') {
            $out['color_story'] = mb_substr($colorStory, 0, 1000);
        }

        $diff = trim((string) ($intent['differentiation_notes'] ?? ''));
        if ($diff !== '') {
            $out['differentiation_notes'] = mb_substr($diff, 0, 1000);
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $compositions
     * @return array<string, mixed>
     */
    public static function normalizeCompositions(array $compositions): array
    {
        $out = [];

        foreach (self::compositionSectionKeys() as $key) {
            $value = strtolower(trim((string) ($compositions[$key] ?? '')));
            $allowed = self::allowedCompositionValues($key);

            if ($value !== '' && in_array($value, $allowed, true)) {
                $out[$key] = $value;
            }
        }

        if (is_array($compositions['section_backgrounds'] ?? null)) {
            $map = WebsiteSectionBackground::sanitizePerSectionMap($compositions['section_backgrounds']);
            if ($map !== []) {
                $out['section_backgrounds'] = $map;
            }
        }

        return $out;
    }

    /**
     * Fill missing or invalid layout keys from validated compositions only.
     *
     * @param  array<string, mixed>  $layoutInput
     * @param  array<string, mixed>  $compositions
     * @return array<string, mixed>
     */
    public static function mergeCompositionsIntoLayoutInput(array $layoutInput, array $compositions): array
    {
        foreach (self::compositionSectionKeys() as $key) {
            $compositionValue = $compositions[$key] ?? null;
            if (! is_string($compositionValue) || $compositionValue === '') {
                continue;
            }

            $current = strtolower(trim((string) ($layoutInput[$key] ?? '')));
            $allowed = self::allowedCompositionValues($key);

            if ($current !== '' && in_array($current, $allowed, true)) {
                continue;
            }

            if (! in_array($compositionValue, $allowed, true)) {
                continue;
            }

            $layoutInput[$key] = $compositionValue;
        }

        if (is_array($compositions['section_backgrounds'] ?? null) && ! is_array($layoutInput['section_backgrounds'] ?? null)) {
            $layoutInput['section_backgrounds'] = $compositions['section_backgrounds'];
        }

        return $layoutInput;
    }

    /**
     * @param  array<string, mixed>  $designIntent
     * @param  array<string, mixed>  $compositions
     * @param  array<string, mixed>  $layoutInput
     */
    public static function fingerprint(array $designIntent, array $compositions, array $layoutInput): string
    {
        $layoutSlice = [];
        foreach (self::compositionSectionKeys() as $key) {
            $layoutSlice[$key] = strtolower(trim((string) ($layoutInput[$key] ?? '')));
        }
        $layoutSlice['skin'] = strtolower(trim((string) ($layoutInput['skin'] ?? '')));

        $blob = [
            'intent' => $designIntent,
            'compositions' => $compositions,
            'layout' => $layoutSlice,
        ];

        ksort($blob);

        return hash('sha256', json_encode($blob, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '');
    }

    /**
     * @param  array<string, mixed>  $designIntent
     */
    public static function isDesignIntentPresent(array $designIntent): bool
    {
        return $designIntent !== [];
    }
}