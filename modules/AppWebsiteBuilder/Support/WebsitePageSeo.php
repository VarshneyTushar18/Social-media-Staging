<?php

namespace Modules\AppWebsiteBuilder\Support;

use Modules\AppWebsiteBuilder\Models\WebsiteSite;

final class WebsitePageSeo
{
    public const TITLE_MAX = 70;

    public const META_MAX = 160;

    /**
     * @return list<string>
     */
    public static function pageKeys(array $content): array
    {
        $keys = [WebsiteWizardPagePlan::PAGE_HOME];
        if (WebsiteMultiPage::usesMultiPage($content)) {
            foreach (WebsiteMultiPage::activeSubpageSlugs($content) as $slug) {
                $keys[] = $slug;
            }
        }

        return array_values(array_unique($keys));
    }

    /**
     * @return array{seo_title: string, meta_description: string, canonical_url: string, noindex: bool}
     */
    public static function forPage(array $content, string $pageKey, WebsiteSite $site, ?string $publicBaseUrl): array
    {
        $pageKey = WebsiteMultiPage::normalizeCurrentPage($pageKey, $content);
        $seo = is_array($content['seo']['pages'][$pageKey] ?? null) ? $content['seo']['pages'][$pageKey] : [];

        $siteName = trim((string) ($content['site_name'] ?? $site->name));
        $tagline = trim((string) ($content['tagline'] ?? ''));
        $seoTitle = trim((string) ($seo['seo_title'] ?? ''));
        $meta = trim((string) ($seo['meta_description'] ?? ''));
        $canonical = trim((string) ($seo['canonical_url'] ?? ''));

        if ($seoTitle === '') {
            $seoTitle = $siteName;
        }
        if ($meta === '') {
            $meta = WebsiteLandingPageHead::trimMetaDescription($tagline);
        }
        if ($canonical === '' && is_string($publicBaseUrl) && $publicBaseUrl !== '') {
            $canonical = self::defaultCanonical($publicBaseUrl, $pageKey);
        }

        return [
            'seo_title' => self::sanitizePlainText($seoTitle, self::TITLE_MAX),
            'meta_description' => self::sanitizePlainText($meta, self::META_MAX),
            'canonical_url' => self::sanitizeUrl($canonical),
            'noindex' => (bool) ($seo['noindex'] ?? false),
        ];
    }

    public static function ensureStructure(array $content): array
    {
        if (! isset($content['seo']) || ! is_array($content['seo'])) {
            $content['seo'] = ['pages' => []];
        }
        if (! isset($content['seo']['pages']) || ! is_array($content['seo']['pages'])) {
            $content['seo']['pages'] = [];
        }

        foreach (self::pageKeys($content) as $key) {
            if (! isset($content['seo']['pages'][$key]) || ! is_array($content['seo']['pages'][$key])) {
                $content['seo']['pages'][$key] = [];
            }
        }

        return $content;
    }

    /**
     * @param  array<string, mixed>  $patch
     */
    public static function validatePatch(array $patch): array
    {
        $clean = [];
        if (array_key_exists('seo_title', $patch)) {
            $clean['seo_title'] = self::sanitizePlainText((string) $patch['seo_title'], self::TITLE_MAX);
        }
        if (array_key_exists('meta_description', $patch)) {
            $clean['meta_description'] = self::sanitizePlainText((string) $patch['meta_description'], self::META_MAX);
        }
        if (array_key_exists('canonical_url', $patch)) {
            $clean['canonical_url'] = self::sanitizeUrl((string) $patch['canonical_url']);
        }
        if (array_key_exists('noindex', $patch)) {
            $clean['noindex'] = (bool) $patch['noindex'];
        }

        return $clean;
    }

    public static function sanitizePlainText(string $value, int $max): string
    {
        $value = trim(strip_tags($value));
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;
        if (mb_strlen($value) > $max) {
            $value = mb_substr($value, 0, $max);
        }
        if (str_contains($value, '<') || str_contains($value, '>')) {
            return '';
        }

        return $value;
    }

    public static function sanitizeUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return '';
        }

        return $url;
    }

    protected static function defaultCanonical(string $base, string $pageKey): string
    {
        $base = rtrim($base, '/');
        if ($pageKey === WebsiteWizardPagePlan::PAGE_HOME || $pageKey === 'home') {
            return $base.'/';
        }

        return $base.'/'.$pageKey;
    }
}