<?php

namespace Modules\AppWebsiteBuilder\Support;

/**
 * Render-time composition helpers (read-only; does not mutate stored content).
 */
final class WebsiteCompositionRender
{
    /**
     * @return list<string>
     */
    public static function legacyHeroStructures(): array
    {
        return ['split', 'center', 'banner', 'overlap'];
    }

    /**
     * @return list<string>
     */
    public static function allowedHeroStructures(): array
    {
        $fromLayout = WebsiteAiLayout::baselineAllowedVariants()['hero'] ?? self::legacyHeroStructures();

        return array_values(array_unique(array_merge($fromLayout, ['fullscreen-overlay'])));
    }

    public static function shouldRenderDiversity(array $content, bool $isPromptSite): bool
    {
        if (! $isPromptSite) {
            return false;
        }

        if ((int) ($content['design_version'] ?? 0) !== 2) {
            return false;
        }

        return WebsiteDesignDiversity::contentHasDiversity($content);
    }

    /**
     * @param  array<string, mixed>  $content
     * @param  array<string, mixed>  $layout  Resolved page layout (from layout_config)
     */
    public static function effectiveHeroStructure(array $content, array $layout): string
    {
        $raw = strtolower(trim((string) ($layout['hero'] ?? '')));
        $allowed = self::allowedHeroStructures();

        if ($raw !== '' && in_array($raw, $allowed, true)) {
            return $raw;
        }

        return 'split';
    }

    /**
     * @param  array<string, mixed>  $content
     * @return list<string>
     */
    public static function modifierBodyClasses(array $content, bool $isPromptSite): array
    {
        if (! self::shouldRenderDiversity($content, $isPromptSite)) {
            return [];
        }

        $intent = is_array($content['design_intent'] ?? null)
            ? WebsiteDesignIntent::normalizeDesignIntent($content['design_intent'])
            : [];

        if ($intent === [] && ! WebsiteDesignDiversity::contentHasDiversity($content)) {
            return [];
        }

        $classes = ['lp-design-diversity-render'];

        $profile = strtolower(trim((string) ($intent['composition_profile'] ?? '')));
        if ($profile !== '' && in_array($profile, WebsiteDesignIntent::allowedCompositionProfiles(), true)) {
            $classes[] = 'lp-composition-profile-'.preg_replace('/[^a-z0-9-]/', '', $profile);
        }

        $typography = strtolower(trim((string) ($intent['typography_mood'] ?? '')));
        if ($typography !== '' && in_array($typography, WebsiteDesignIntent::allowedTypographyMoods(), true)) {
            $classes[] = 'lp-typography-mood-'.preg_replace('/[^a-z0-9-]/', '', $typography);
        }

        return $classes;
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    public static function readDesignIntent(array $content): array
    {
        if (! is_array($content['design_intent'] ?? null)) {
            return [];
        }

        return WebsiteDesignIntent::normalizeDesignIntent($content['design_intent']);
    }

    /**
     * @return list<string>
     */
    public static function allowedServicesLayouts(bool $includePhase3 = true): array
    {
        return WebsiteAiLayout::allowedVariants($includePhase3)['services'] ?? ['image-cards'];
    }

    /**
     * @param  array<string, mixed>  $layout
     */
    public static function effectiveServicesLayout(array $layout, bool $includePhase3 = true): string
    {
        $raw = strtolower(trim((string) ($layout['services'] ?? '')));
        $allowed = self::allowedServicesLayouts($includePhase3);

        if ($raw !== '' && in_array($raw, $allowed, true)) {
            return $raw;
        }

        return 'image-cards';
    }

    /**
     * @return list<string>
     */
    public static function allowedAboutLayouts(): array
    {
        return WebsiteAiLayout::baselineAllowedVariants()['about'] ?? ['split'];
    }

    /**
     * @param  array<string, mixed>  $layout
     */
    public static function effectiveAboutLayout(array $layout): string
    {
        $raw = strtolower(trim((string) ($layout['about'] ?? '')));
        $allowed = self::allowedAboutLayouts();

        if ($raw !== '' && in_array($raw, $allowed, true)) {
            return $raw;
        }

        return 'split';
    }

    /**
     * @return list<string>
     */
    public static function allowedHighlightsLayouts(bool $includePhase3 = true): array
    {
        return WebsiteAiLayout::allowedVariants($includePhase3)['highlights'] ?? ['icon-cards'];
    }

    /**
     * @param  array<string, mixed>  $layout
     */
    public static function effectiveHighlightsLayout(array $layout, bool $includePhase3 = true): string
    {
        $raw = strtolower(trim((string) ($layout['highlights'] ?? '')));
        $allowed = self::allowedHighlightsLayouts($includePhase3);

        if ($raw !== '' && in_array($raw, $allowed, true)) {
            return $raw;
        }

        return 'icon-cards';
    }

    /**
     * @return list<string>
     */
    public static function allowedFaqLayouts(): array
    {
        return WebsiteAiLayout::baselineAllowedVariants()['faq'] ?? ['accordion'];
    }

    /**
     * @param  array<string, mixed>  $layout
     */
    public static function effectiveFaqLayout(array $layout): string
    {
        $raw = strtolower(trim((string) ($layout['faq'] ?? '')));
        $allowed = self::allowedFaqLayouts();

        if ($raw !== '' && in_array($raw, $allowed, true)) {
            return $raw;
        }

        return 'accordion';
    }

    /**
     * @return list<string>
     */
    public static function allowedContactLayouts(): array
    {
        return WebsiteAiLayout::baselineAllowedVariants()['contact'] ?? ['gradient'];
    }

    /**
     * @param  array<string, mixed>  $layout
     */
    public static function effectiveContactLayout(array $layout): string
    {
        $raw = strtolower(trim((string) ($layout['contact'] ?? '')));
        $allowed = self::allowedContactLayouts();

        if ($raw !== '' && in_array($raw, $allowed, true)) {
            return $raw;
        }

        return 'gradient';
    }

    /**
     * @return list<string>
     */
    public static function allowedNavLayouts(): array
    {
        return WebsiteAiLayout::baselineAllowedVariants()['nav'] ?? ['light'];
    }

    /**
     * @param  array<string, mixed>  $layout
     */
    public static function effectiveNavLayout(array $layout): string
    {
        $raw = strtolower(trim((string) ($layout['nav'] ?? '')));
        $allowed = self::allowedNavLayouts();

        if ($raw !== '' && in_array($raw, $allowed, true)) {
            return $raw;
        }

        return 'light';
    }

    /**
     * Typography mood CSS variables for diversity-rendered prompt sites (read-only).
     *
     * @param  array<string, mixed>  $content
     * @return array<string, string>
     */
    public static function typographyCssVariables(array $content, bool $isPromptSite): array
    {
        if (! self::shouldRenderDiversity($content, $isPromptSite)) {
            return [];
        }

        $mood = WebsiteTypographyMood::effectiveMoodFromContent($content);
        if ($mood === '') {
            return [];
        }

        return WebsiteTypographyMood::cssVariablesForMood($mood);
    }
}