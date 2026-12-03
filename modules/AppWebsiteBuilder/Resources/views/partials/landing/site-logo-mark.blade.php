@php
    $siteLogoUrl = trim((string) ($siteLogoUrl ?? ''));
    $imageSizeClass = 'lp-site-logo-mark h-11 w-auto max-h-[3.25rem] max-w-[min(10rem,38vw)] sm:max-h-14';
@endphp
@if ($siteLogoUrl !== '')
    <img
        src="{{ $siteLogoUrl }}"
        alt=""
        @class([
            'shrink-0 object-contain',
            $imageSizeClass,
            $markClass ?? '',
        ])
        loading="{{ (string) ($logoLoading ?? 'lazy') }}"
        decoding="async"
        referrerpolicy="no-referrer"
    />
@endif