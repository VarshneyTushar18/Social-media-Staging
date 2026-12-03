@php
    use Modules\AppWebsiteBuilder\Support\WebsiteContentLanguage;
    use Modules\AppWebsiteBuilder\Support\WebsiteDesignPhase4;
    use Modules\AppWebsiteBuilder\Support\WebsiteLandingPageHead;

    $designPhase4 = WebsiteDesignPhase4::contentHasPhase4($content);
    $pageLang = $designPhase4
        ? WebsiteContentLanguage::htmlLang((string) data_get($content, 'content_language', 'en'))
        : str_replace('_', '-', app()->getLocale());
    $pageDir = $designPhase4
        ? WebsiteContentLanguage::htmlDirection((string) data_get($content, 'content_language', 'en'))
        : 'ltr';
@endphp
<!DOCTYPE html>
<html lang="{{ $pageLang }}" dir="{{ $pageDir }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @if ($designPhase4)
        @include('appwebsitebuilder::partials.landing.page-head-meta', [
            'content' => $content,
            'siteName' => $site->name,
            'skipTitle' => false,
            'pageHeadMeta' => WebsiteLandingPageHead::metaBundle($content, $site->name),
        ])
    @else
        <title>{{ $site->name }}</title>
    @endif
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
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
        'navMode' => $navMode ?? \Modules\AppWebsiteBuilder\Support\WebsiteMultiPage::NAV_MODE_RELATIVE,
        'v2FontsInHead' => (int) data_get($content, 'design_version', 0) === 2,
    ])
</body>
</html>