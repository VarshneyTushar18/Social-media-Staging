@include('appwebsitebuilder::partials.landing-site', [
    'site' => $site,
    'content' => $content,
    'currentPage' => $currentPage ?? 'home',
    'navMode' => $navMode ?? \Modules\AppWebsiteBuilder\Support\WebsiteMultiPage::NAV_MODE_PREVIEW,
])
