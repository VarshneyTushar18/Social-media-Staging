<?php

namespace Modules\AppWebsiteBuilder\Support;

final class WebsiteAiEditIntent
{
    public static function requestsUiChange(string $instruction): bool
    {
        $blob = strtolower(trim($instruction));

        if ($blob === '') {
            return false;
        }

        return (bool) preg_match(
            '/\b(ui|ux|layout|look|design|style|theme|color|colour|scheme|pattern|palette|rebrand|branding|modern|minimal|surface|skin|visual|appearance|aesthetic|typography)\b/',
            $blob,
        );
    }

    public static function requestsImageChange(string $instruction): bool
    {
        $blob = strtolower(trim($instruction));

        if ($blob === '') {
            return false;
        }

        return (bool) preg_match(
            '/\b(image|images|photo|photos|picture|pictures|logo|icon|hero shot|regenerat|new photo|replace photo|stock photo|headshot|background photo)\b/',
            $blob,
        );
    }

    /**
     * @param  array<string, mixed>  $actions
     * @return array<string, mixed>
     */
    public static function filterImageActions(array $actions, string $instruction): array
    {
        if ($actions === []) {
            return [];
        }

        if (self::requestsImageChange($instruction)) {
            return $actions;
        }

        if (self::requestsUiChange($instruction)) {
            return [];
        }

        $filtered = $actions;

        foreach (['regenerate_logo', 'regenerate_hero', 'regenerate_about', 'regenerate_contact', 'regenerate_service_images'] as $key) {
            unset($filtered[$key]);
        }

        return $filtered;
    }
}