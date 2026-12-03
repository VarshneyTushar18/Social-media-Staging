<?php

namespace Modules\AppWebsiteBuilder\Support;

/**
 * Phase 4 marker: team safety, language, images, SEO head (v2 sites only).
 */
final class WebsiteDesignPhase4
{
    public static function configEnabled(): bool
    {
        return filter_var(config('website_builder.design_v2_phase4', true), FILTER_VALIDATE_BOOLEAN);
    }

    public static function willApplyOnNewGeneration(): bool
    {
        return config('website_builder.design_v2', true) && self::configEnabled();
    }

    /**
     * @param  array<string, mixed>  $content
     */
    public static function contentHasPhase4(array $content): bool
    {
        return ($content['design_phase4'] ?? false) === true
            && (int) ($content['design_version'] ?? 0) === 2;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public static function applyGenerationMarker(array $payload): array
    {
        if ((int) ($payload['design_version'] ?? 0) !== 2) {
            return $payload;
        }

        if (self::configEnabled()) {
            $payload['design_phase4'] = true;
        }

        return $payload;
    }
}