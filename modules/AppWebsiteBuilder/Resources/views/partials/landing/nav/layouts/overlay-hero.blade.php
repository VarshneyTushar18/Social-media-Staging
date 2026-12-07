@php
    $navOverlayOnHero = (bool) ($showHero ?? false);
@endphp

<nav @class([
    'lp-site-nav lp-nav-layout-overlay-hero z-40 w-full backdrop-blur-md',
    'lp-nav-overlay-on-hero' => $navOverlayOnHero,
    'lp-nav-prompt-structure' => $promptNavLayout ?? false,
    'absolute inset-x-0 top-0 border-b border-white/15 bg-slate-950/25 text-white' => $navOverlayOnHero,
    'relative sticky top-0 border-b border-slate-200/90 bg-white/95 text-slate-900' => ! $navOverlayOnHero,
])>
    <div class="lp-nav-bar lp-nav-overlay-bar mx-auto flex h-14 max-w-6xl items-center justify-between gap-2 px-3 sm:h-16 sm:gap-3 sm:px-6">
        @php $navBrandAlignment = 'start'; @endphp
        @php $navContrastLight = $navOverlayOnHero; @endphp
        @include('appwebsitebuilder::partials.landing.nav._brand')

        <div class="lp-nav-desktop min-w-0 items-center gap-3 lg:gap-5">
            @foreach ($navLinks as $link)
                @include('appwebsitebuilder::partials.landing.nav._link', ['link' => $link])
            @endforeach
            @include('appwebsitebuilder::partials.landing.nav._cta', [
                'ctaClassList' => array_values(array_filter([
                    'lp-nav-desktop-cta inline-flex rounded-full px-3.5 py-2 text-xs sm:px-4 sm:text-sm',
                    $navOverlayOnHero ? 'ring-1 ring-white/30' : null,
                ])),
            ])
        </div>

        @include('appwebsitebuilder::partials.landing.nav._toggle')
    </div>

    @php $navContrastLight = $navOverlayOnHero; @endphp
    @include('appwebsitebuilder::partials.landing.nav._mobile-panel')
</nav>