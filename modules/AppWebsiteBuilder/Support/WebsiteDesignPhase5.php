<?php

namespace Modules\AppWebsiteBuilder\Support;

/**
 * Phase 5 marker: English-only content mode, published favicon fix, export prep (v2 sites only).
 */
final class WebsiteDesignPhase5
{
    public static function configEnabled(): bool
    {
        return filter_var(config('website_builder.design_v2_phase5', false), FILTER_VALIDATE_BOOLEAN);
    }

    public static function willApplyOnNewGeneration(): bool
    {
        return config('website_builder.design_v2', true)
            && WebsiteDesignPhase4::configEnabled()
            && self::configEnabled();
    }

    /**
     * @param  array<string, mixed>  $content
     */
    public static function contentHasPhase5(array $content): bool
    {
        return ($content['design_phase5'] ?? false) === true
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
            $payload['design_phase5'] = true;
        }

        return $payload;
    }
}