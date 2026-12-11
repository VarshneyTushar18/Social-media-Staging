@php
    use Modules\AppWebsiteBuilder\Support\WebsiteLandingPageHead;

    $skipTitle = (bool) ($skipTitle ?? false);
    $meta = is_array($pageHeadMeta ?? null)
        ? $pageHeadMeta
        : WebsiteLandingPageHead::metaBundle($content ?? [], (string) ($siteName ?? data_get($content, 'site_name', '')));
@endphp

@if (! $skipTitle && ($meta['title'] ?? '') !== '')
    <title>{{ e($meta['title']) }}</title>
@endif

@if (($meta['description'] ?? '') !== '')
    <meta name="description" content="{{ e($meta['description']) }}">
@endif

@if (($meta['canonical_url'] ?? '') !== '')
    <link rel="canonical" href="{{ e($meta['canonical_url']) }}">
@endif

@if (($meta['title'] ?? '') !== '')
    <meta property="og:title" content="{{ e($meta['title']) }}">
@endif

@if (($meta['description'] ?? '') !== '')
    <meta property="og:description" content="{{ e($meta['description']) }}">
@endif

@if (($meta['og_image'] ?? '') !== '')
    <meta property="og:image" content="{{ e($meta['og_image']) }}">
@endif

<meta property="og:type" content="website">

@if (($meta['favicon'] ?? '') !== '')
    <link rel="icon" href="{{ e($meta['favicon']) }}" type="image/png">
    @if (! empty($businessAppleTouchIcon))
        <link rel="apple-touch-icon" href="{{ e($meta['favicon']) }}">
    @endif
@endif

@if (($meta['hero_preload'] ?? '') !== '')
    <link rel="preload" as="image" href="{{ e($meta['hero_preload']) }}" fetchpriority="high">
@endif