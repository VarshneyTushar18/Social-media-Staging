<?php

namespace Modules\AppWebsiteBuilder\Support;

/**
 * Phase 3 marker: layout extras, motion, logo color, team/process data (v2 sites only).
 */
final class WebsiteDesignPhase3
{
    public const DESIGN_PHASE = 3;

    public static function configEnabled(): bool
    {
        return filter_var(config('website_builder.design_v2_phase3', true), FILTER_VALIDATE_BOOLEAN);
    }

    public static function willApplyOnNewGeneration(): bool
    {
        return config('website_builder.design_v2', true) && self::configEnabled();
    }

    /**
     * @param  array<string, mixed>  $content
     */
    public static function contentHasPhase3(array $content): bool
    {
        return (int) ($content['design_phase'] ?? 0) === self::DESIGN_PHASE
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
            $payload['design_phase'] = self::DESIGN_PHASE;
        }

        return $payload;
    }
}