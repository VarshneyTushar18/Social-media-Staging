<?php

namespace Modules\AppWebsiteBuilder\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;
use Modules\AppWebsiteBuilder\Models\WebsiteSite;
use Modules\AppWebsiteBuilder\Support\WebsiteLandingAssets;
use Modules\AppWebsiteBuilder\Support\WebsitePageSeo;
use Modules\AppWebsiteBuilder\Support\WebsitePublishedSeo;
use Modules\AppWebsiteBuilder\Support\WebsiteSubdomain;

class PublishedSeoController
{
    public function sitemap(string $subdomainSlug): Response
    {
        $site = $this->resolveSite($subdomainSlug);
        abort_unless($site, 404);

        $content = $this->enrichedContent($site);
        $urls = WebsitePublishedSeo::sitemapUrls($site, $content);

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as $row) {
            $xml .= '  <url><loc>'.e($row['loc']).'</loc>';
            if (! empty($row['lastmod'])) {
                $xml .= '<lastmod>'.e($row['lastmod']).'</lastmod>';
            }
            $xml .= '</url>'."\n";
        }
        $xml .= '</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(string $subdomainSlug): Response
    {
        $site = $this->resolveSite($subdomainSlug);
        abort_unless($site, 404);

        $body = WebsitePublishedSeo::robotsTxt($site, $this->enrichedContent($site));

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    protected function resolveSite(string $subdomainSlug): ?WebsiteSite
    {
        if (! Schema::hasTable('website_sites')) {
            return null;
        }

        $slug = WebsiteSubdomain::normalize($subdomainSlug);
        if ($slug === '' || WebsiteSubdomain::validationError($slug) !== null) {
            return null;
        }

        return WebsiteSite::query()
            ->where('subdomain_slug', $slug)
            ->where('status', WebsiteSite::STATUS_PUBLISHED)
            ->first();
    }

    /**
     * @return array<string, mixed>
     */
    protected function enrichedContent(WebsiteSite $site): array
    {
        $raw = is_array($site->generated_content) ? $site->generated_content : [];

        return WebsitePageSeo::ensureStructure(WebsiteLandingAssets::enrich(
            $raw,
            (string) ($site->site_type ?? $site->name),
            (string) ($raw['user_prompt'] ?? ''),
        ));
    }
}