@php
    $orgName = e((string) ($organizationName ?? data_get($content, 'site_name', '')));
    $pageUrl = e((string) ($pageUrl ?? ''));
    $pageTitle = e((string) ($pageTitle ?? $orgName));
    $pageDescription = e((string) ($pageDescription ?? ''));
    $logoUrl = e((string) ($logoUrl ?? ''));
@endphp
<script type="application/ld+json">
{!! json_encode(array_filter([
    '@context' => 'https://schema.org',
    '@graph' => array_values(array_filter([
        array_filter([
            '@type' => 'Organization',
            'name' => (string) ($organizationName ?? data_get($content, 'site_name', '')),
            'url' => (string) ($siteUrl ?? ''),
            'logo' => ($logoUrl ?? '') !== '' ? (string) $logoUrl : null,
        ]),
        array_filter([
            '@type' => 'WebPage',
            'name' => (string) ($pageTitle ?? ''),
            'description' => (string) ($pageDescription ?? ''),
            'url' => (string) ($pageUrl ?? ''),
            'isPartOf' => ['@type' => 'WebSite', 'name' => (string) ($organizationName ?? data_get($content, 'site_name', ''))],
        ]),
    ])),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>