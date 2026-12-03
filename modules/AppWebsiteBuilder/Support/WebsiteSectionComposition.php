<?php

namespace Modules\AppWebsiteBuilder\Support;

/**
 * Prompt-only helpers for section visual rhythm (no layout config mutation).
 */
final class WebsiteSectionComposition
{
    public static function servicesUsesHeavyCardGrid(string $servicesStyle): bool
    {
        $servicesStyle = strtolower(trim($servicesStyle));

        return in_array($servicesStyle, ['image-cards', 'product-grid'], true);
    }

    public static function highlightsUsesIconCardGrid(string $highlightsStyle): bool
    {
        return strtolower(trim($highlightsStyle)) === 'icon-cards';
    }

    /**
     * Home: services then highlights in canonical order — add separation when both read as card grids.
     */
    public static function shouldSeparateHighlightsFromServices(
        string $servicesStyle,
        string $highlightsStyle,
        bool $isPromptSite,
    ): bool {
        if (! $isPromptSite) {
            return false;
        }

        return self::servicesUsesHeavyCardGrid($servicesStyle)
            && self::highlightsUsesIconCardGrid($highlightsStyle);
    }
}