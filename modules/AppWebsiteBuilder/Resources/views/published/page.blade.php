@php
    use Modules\AppWebsiteBuilder\Support\WebsiteContentLanguage;
    use Modules\AppWebsiteBuilder\Support\WebsiteDesignPhase4;
    use Modules\AppWebsiteBuilder\Support\WebsiteDesignPhase5;
    use Modules\AppWebsiteBuilder\Support\WebsiteLandingPageHead;

    $designPhase4 = WebsiteDesignPhase4::contentHasPhase4($content);
    $designPhase5 = WebsiteDesignPhase5::contentHasPhase5($content);
    $pageHeadMeta = $designPhase4
        ? WebsiteLandingPageHead::metaBundle($content, $site->name)
        : [];
    $skipAppFavicon = $designPhase5 && ($pageHeadMeta['favicon'] ?? '') !== '';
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
        'title' => $site->name,
        'skipAppFavicon' => $skipAppFavicon,
    ])
    @if ($designPhase4)
        @include('appwebsitebuilder::partials.landing.page-head-meta', [
            'content' => $content,
            'siteName' => $site->name,
            'skipTitle' => true,
            'pageHeadMeta' => $pageHeadMeta,
            'businessAppleTouchIcon' => $skipAppFavicon,
        ])
    @endif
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
