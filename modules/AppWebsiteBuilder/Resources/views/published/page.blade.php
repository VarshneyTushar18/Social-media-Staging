@php
    use Modules\AppWebsiteBuilder\Support\WebsiteContentLanguage;
    use Modules\AppWebsiteBuilder\Support\WebsiteDesignPhase4;
    use Modules\AppWebsiteBuilder\Support\WebsiteDesignPhase5;
    use Modules\AppWebsiteBuilder\Support\WebsiteLandingHtmlExporter;
    use Modules\AppWebsiteBuilder\Support\WebsiteLandingPageHead;

    $designPhase4 = WebsiteDesignPhase4::contentHasPhase4($content);
    $designPhase5 = WebsiteDesignPhase5::contentHasPhase5($content);
    $pageSeoRow = is_array($pageSeo ?? null) ? $pageSeo : [];
    $pageHeadMeta = WebsiteLandingPageHead::metaBundle($content, $site->name, $pageSeoRow);
    $skipAppFavicon = $designPhase5 && ($pageHeadMeta['favicon'] ?? '') !== '';
    $pageCanonical = (string) ($pageSeoRow['canonical_url'] ?? $pageHeadMeta['canonical_url'] ?? '');
    $logoForSchema = trim((string) data_get($content, 'site_logo_url', ''));
    $logoForSchema = $logoForSchema !== '' ? WebsiteLandingHtmlExporter::absoluteImageUrl($logoForSchema) : '';
@endphp
<!DOCTYPE html>
<html @if ($designPhase4)
    lang="{{ WebsiteContentLanguage::htmlLang((string) data_get($content, 'content_language', 'en')) }}"
    dir="{{ WebsiteContentLanguage::htmlDirection((string) data_get($content, 'content_language', 'en')) }}"
@else
    lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    dir="{{ current_locale_direction() }}"
@endif
>
<head>
    @include(theme_view('partials.head', 'app'), [
        'title' => $pageHeadMeta['title'] ?? $site->name,
        'skipAppFavicon' => $skipAppFavicon,
    ])
    @include('appwebsitebuilder::partials.landing.page-head-meta', [
        'content' => $content,
        'siteName' => $site->name,
        'skipTitle' => false,
        'pageHeadMeta' => $pageHeadMeta,
        'businessAppleTouchIcon' => $skipAppFavicon,
    ])
    @include('appwebsitebuilder::partials.landing.json-ld', [
        'content' => $content,
        'organizationName' => data_get($content, 'site_name', $site->name),
        'siteUrl' => $publicBase ?? '',
        'pageUrl' => $pageCanonical,
        'pageTitle' => $pageHeadMeta['title'] ?? $site->name,
        'pageDescription' => $pageHeadMeta['description'] ?? '',
        'logoUrl' => $logoForSchema,
    ])
    @if ((int) data_get($content, 'design_version', 0) === 2)
        @include('appwebsitebuilder::partials.landing.v2-fonts', ['content' => $content])
    @endif
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.9/dist/cdn.min.js"></script>
</head>
<body class="antialiased bg-white text-slate-900">
    @include('appwebsitebuilder::partials.landing-site', [
        'site' => $site,
        'content' => $content,
        'publicMode' => true,
        'currentPage' => $currentPage ?? 'home',
        'navMode' => $navMode ?? \Modules\AppWebsiteBuilder\Support\WebsiteMultiPage::NAV_MODE_PUBLISHED,
        'v2FontsInHead' => (int) data_get($content, 'design_version', 0) === 2,
    ])
</body>
</html>