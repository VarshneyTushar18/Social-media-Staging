<?php

namespace Modules\AppWebsiteBuilder\Support;

/**
 * Design diversity marker: expanded shell design_intent / compositions and AI-first layout (v2 only).
 */
final class WebsiteDesignDiversity
{
    public static function configEnabled(): bool
    {
        return filter_var(config('website_builder.design_diversity', false), FILTER_VALIDATE_BOOLEAN);
    }

    public static function willApplyOnNewGeneration(): bool
    {
        return config('website_builder.design_v2', true)
            && self::configEnabled();
    }

    /**
     * @param  array<string, mixed>  $content
     */
    public static function contentHasDiversity(array $content): bool
    {
        return ($content['design_diversity'] ?? false) === true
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
            $payload['design_diversity'] = true;
        }

        return $payload;
    }
}