<?php

namespace Modules\AppWebsiteBuilder\Support;

final class WebsiteLandingPageHead
{
    public const META_DESCRIPTION_MAX = 155;

    public static function trimMetaDescription(string $tagline): string
    {
        $tagline = trim(preg_replace('/\s+/u', ' ', $tagline) ?? $tagline);

        if ($tagline === '') {
            return '';
        }

        if (mb_strlen($tagline) <= self::META_DESCRIPTION_MAX) {
            return $tagline;
        }

        $cut = mb_substr($tagline, 0, self::META_DESCRIPTION_MAX - 1);
        $lastSpace = mb_strrpos($cut, ' ');
        if ($lastSpace !== false && $lastSpace > 40) {
            $cut = mb_substr($cut, 0, $lastSpace);
        }

        return rtrim($cut, ".,;:").'…';
    }

    public static function isAbsoluteHttpUrl(string $url): bool
    {
        $url = trim($url);

        return $url !== ''
            && (str_starts_with($url, 'https://') || str_starts_with($url, 'http://'));
    }

    /**
     * @param  array<string, mixed>  $content
     */
    public static function heroImageForPreload(array $content): string
    {
        $heroUrl = trim((string) data_get($content, 'hero_image_url', ''));

        if ($heroUrl === '') {
            return '';
        }

        $absolute = WebsiteLandingHtmlExporter::absoluteImageUrl($heroUrl);

        return self::isAbsoluteHttpUrl($absolute) ? $absolute : '';
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array{
     *   title: string,
     *   description: string,
     *   og_image: string,
     *   favicon: string,
     *   hero_preload: string,
     * }
     */
    public static function metaBundle(array $content, string $siteName, ?array $pageSeo = null): array
    {
        $title = trim((string) ($pageSeo['seo_title'] ?? ''));
        if ($title === '') {
            $title = trim($siteName);
        }
        $description = trim((string) ($pageSeo['meta_description'] ?? ''));
        if ($description === '') {
            $tagline = trim((string) data_get($content, 'tagline', ''));
            $description = self::trimMetaDescription($tagline);
        }

        $hero = trim((string) data_get($content, 'hero_image_url', ''));
        $ogImage = $hero !== '' ? WebsiteLandingHtmlExporter::absoluteImageUrl($hero) : '';
        if (! self::isAbsoluteHttpUrl($ogImage)) {
            $ogImage = '';
        }

        $logo = trim((string) data_get($content, 'site_logo_url', ''));
        $favicon = $logo !== '' ? WebsiteLandingHtmlExporter::absoluteImageUrl($logo) : '';
        if (! self::isAbsoluteHttpUrl($favicon)) {
            $favicon = '';
        }

        $canonical = trim((string) ($pageSeo['canonical_url'] ?? ''));

        return [
            'title' => $title,
            'description' => $description,
            'canonical_url' => $canonical,
            'og_image' => $ogImage,
            'favicon' => $favicon,
            'hero_preload' => self::heroImageForPreload($content),
        ];
    }
}