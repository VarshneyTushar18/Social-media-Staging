@php
    use Modules\AppWebsiteBuilder\Support\WebsiteFontPairs;

    $pairId = WebsiteFontPairs::sanitizeId((string) data_get($content ?? [], 'theme.font_pair', ''))
        ?: WebsiteFontPairs::DEFAULT_PAIR;
    $selfHost = filter_var(config('website_builder.fonts_self_host', false), FILTER_VALIDATE_BOOLEAN);
    $fontsHref = $selfHost
        ? asset('fonts/website-builder/'.$pairId.'.css')
        : WebsiteFontPairs::googleFontsUrl($pairId);
@endphp
@if (! $selfHost)
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
@endif
<link rel="stylesheet" href="{{ $fontsHref }}">