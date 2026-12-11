<?php

namespace Modules\AppWebsiteBuilder\Support;

use Modules\AppWebsiteBuilder\Models\WebsiteSite;

final class WebsitePublishedSeo
{
    /**
     * @return list<array{loc: string, lastmod?: string}>
     */
    public static function sitemapUrls(WebsiteSite $site, array $content): array
    {
        $slug = (string) ($site->subdomain_slug ?? '');
        $base = $slug !== '' ? WebsitePublishConfig::publicUrl($slug) : null;
        if ($base === null) {
            return [];
        }

        $base = rtrim($base, '/');
        $urls = [];
        $lastmod = $site->updated_at?->toAtomString();

        foreach (WebsitePageSeo::pageKeys($content) as $pageKey) {
            $seo = WebsitePageSeo::forPage($content, $pageKey, $site, $base);
            if ($seo['noindex']) {
                continue;
            }
            $loc = $seo['canonical_url'] !== '' ? $seo['canonical_url'] : WebsitePageSeo::forPage($content, $pageKey, $site, $base)['canonical_url'];
            $urls[] = array_filter([
                'loc' => $loc,
                'lastmod' => $lastmod,
            ]);
        }

        return $urls;
    }

    public static function robotsTxt(WebsiteSite $site, array $content): string
    {
        $slug = (string) ($site->subdomain_slug ?? '');
        $base = $slug !== '' ? WebsitePublishConfig::publicUrl($slug) : '';
        $base = $base !== null ? rtrim($base, '/') : '';
        $lines = ["User-agent: *", 'Allow: /'];
        if ($base !== '') {
            $lines[] = 'Sitemap: '.$base.'/sitemap.xml';
        }

        return implode("\n", $lines)."\n";
    }
}