<a
    href="{{ $navBrandHref ?? '#home' }}"
    @class([
        'lp-nav-brand flex min-w-0 items-center gap-2 overflow-hidden sm:gap-3',
        'flex-1 justify-start' => ($navBrandAlignment ?? 'start') === 'start',
        'flex-1 justify-center' => ($navBrandAlignment ?? 'start') === 'center',
        'shrink-0' => ($navBrandAlignment ?? 'start') === 'shrink',
    ])
    @if($previewEmbed ?? false) wire:navigate @endif
    x-on:click="mobileNav = false"
>
    @if ($hasSiteLogo)
        <span class="lp-site-brand-logo shrink-0">
            @include('appwebsitebuilder::partials.landing.site-logo-mark', [
                'siteName' => $siteName,
                'siteLogoUrl' => $siteLogoUrl ?? '',
                'brand' => $brand,
                'logoLoading' => 'eager',
            ])
        </span>
    @else
        <span @class([
            'lp-site-brand-name min-w-0 truncate text-sm font-bold leading-snug sm:text-base',
            'text-slate-900' => ! $navContrastLight,
            'text-white' => $navContrastLight,
        ])>{{ $siteName }}</span>
    @endif
</a>