@php
    $navStyle = (string) ($layout['nav'] ?? 'light');
    $navIsDark = $navStyle === 'dark';
    $navIsMinimal = $navStyle === 'minimal';
    $headerButtonCta = \Modules\AppWebsiteBuilder\Support\WebsiteLandingHeaderCopy::shortNavCta(
        trim((string) ($navCta ?? $heroCta ?? '')),
    );
    $hasSiteLogo = trim((string) ($siteLogoUrl ?? '')) !== '';
    $useStandardNav = (bool) ($useStandardNav ?? ($useBrandNav ?? false));
    $navContrastLight = $navIsDark && ! $useStandardNav;
@endphp

<nav @class([
    'lp-site-nav relative sticky top-0 z-30 backdrop-blur-md',
    'lp-site-nav--standard' => $useStandardNav,
    'lp-site-nav--dark' => $navIsDark && ! $useStandardNav,
    'lp-site-nav--minimal' => $navIsMinimal && ! $useStandardNav,
    'border-b border-slate-200/90 bg-white/95' => ($useStandardNav || (! $navContrastLight && ! $navIsMinimal)),
    'border-b border-slate-800 bg-slate-950/95 text-white' => $navIsDark && ! $useStandardNav,
    'border-b border-transparent bg-white/80' => $navIsMinimal && ! $useStandardNav,
])>
    <div class="lp-nav-bar flex h-14 items-center justify-between gap-2 px-3 sm:h-16 sm:gap-3 sm:px-6">
        <a
            href="{{ $navBrandHref ?? '#home' }}"
            @class(['lp-nav-brand flex min-w-0 flex-1 items-center gap-2 overflow-hidden pr-1 sm:gap-3 sm:pr-2'])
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

        <div class="lp-nav-desktop min-w-0 items-center gap-3 lg:gap-5">
            @foreach ($navLinks as $link)
                <a
                    href="{{ $link['href'] }}"
                    @if($previewEmbed ?? false) wire:navigate @endif
                    @class([
                        'shrink-0 text-sm font-medium transition',
                        'text-slate-600 hover:text-slate-900' => ! $navContrastLight,
                        'text-slate-300 hover:text-white' => $navContrastLight,
                    ])
                >{{ $link['label'] }}</a>
            @endforeach
            <a
                href="{{ $navCtaHref ?? '#contact' }}"
                @if($previewEmbed ?? false) wire:navigate @endif
                class="lp-cta lp-btn-primary lp-nav-desktop-cta inline-flex shrink-0 items-center justify-center whitespace-nowrap rounded-full px-3.5 py-2 text-center text-xs font-semibold leading-snug shadow-sm sm:px-4 sm:text-sm"
                title="{{ $headerButtonCta }}"
            >
                {{ $headerButtonCta }}
            </a>
        </div>

        <button
            type="button"
            @class([
                'lp-nav-toggle shrink-0 inline-flex h-10 w-10 items-center justify-center rounded-xl border',
                'border-slate-200 text-slate-700' => ! $navContrastLight,
                'border-white/35 text-white' => $navContrastLight,
            ])
            x-on:click="mobileNav = !mobileNav"
            aria-label="{{ __('Menu') }}"
        >
            <i class="fa-solid" x-bind:class="mobileNav ? 'fa-xmark' : 'fa-bars'"></i>
        </button>
    </div>

    <div
        @class([
            'lp-nav-mobile-panel absolute inset-x-0 top-full z-40 max-h-[min(70vh,22rem)] overflow-y-auto border-t px-4 py-3 shadow-lg',
            'border-slate-200 bg-white' => ! $navContrastLight,
            'border-slate-700 bg-slate-950 text-white' => $navContrastLight,
        ])
        x-show="mobileNav"
        x-cloak
        x-on:click.outside="mobileNav = false"
    >
        <div class="space-y-1">
            @foreach ($navLinks as $link)
                <a
                    href="{{ $link['href'] }}"
                    @if($previewEmbed ?? false) wire:navigate @endif
                    @class([
                        'block rounded-lg px-3 py-2 text-sm font-medium',
                        'text-slate-700 hover:bg-slate-50' => ! $navContrastLight,
                        'text-slate-200 hover:bg-white/10' => $navContrastLight,
                    ])
                    x-on:click="mobileNav = false"
                >
                    {{ $link['label'] }}
                </a>
            @endforeach
            <a
                href="{{ $navCtaHref ?? '#contact' }}"
                @if($previewEmbed ?? false) wire:navigate @endif
                class="lp-cta lp-btn-primary mt-2 block w-full rounded-lg px-4 py-3 text-center text-sm font-semibold leading-snug"
                x-on:click="mobileNav = false"
            >
                {{ $headerButtonCta }}
            </a>
        </div>
    </div>

    <div
        class="lp-nav-mobile-backdrop absolute inset-x-0 top-full z-[35] h-[200vh]"
        x-show="mobileNav"
        x-cloak
        x-on:click="mobileNav = false"
        aria-hidden="true"
    ></div>
</nav>
