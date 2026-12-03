<?php

namespace Modules\AppWebsiteBuilder\Support;

use Illuminate\View\View;
use Modules\AppWebsiteBuilder\Models\WebsiteSite;

class PublishedWebsiteResponder
{
    public static function viewForSite(WebsiteSite $site, ?string $page = null): View
    {
        $raw = is_array($site->generated_content) ? $site->generated_content : [];

        $content = WebsiteLandingAssets::enrich(
            $raw,
            (string) ($site->site_type ?? $site->name),
            (string) ($raw['user_prompt'] ?? ''),
        );

        $currentPage = WebsiteMultiPage::normalizeCurrentPage($page, $content);

        return view('appwebsitebuilder::published.page', [
            'site' => $site,
            'content' => $content,
            'currentPage' => $currentPage,
            'navMode' => WebsiteMultiPage::NAV_MODE_PUBLISHED,
        ]);
    }
}
