<nav @class([
    'lp-site-nav lp-nav-layout-classic relative sticky top-0 z-30 backdrop-blur-md',
    'lp-site-nav--standard' => $useStandardNav,
    'lp-site-nav--dark' => $navIsDark && ! $useStandardNav,
    'lp-site-nav--minimal' => $navIsMinimal && ! $useStandardNav,
    'border-b border-slate-200/90 bg-white/95' => ($useStandardNav || (! $navContrastLight && ! $navIsMinimal)),
    'border-b border-slate-800 bg-slate-950/95 text-white' => $navIsDark && ! $useStandardNav,
    'border-b border-transparent bg-white/80' => $navIsMinimal && ! $useStandardNav,
])>
    <div class="lp-nav-bar flex h-14 items-center justify-between gap-2 px-3 sm:h-16 sm:gap-3 sm:px-6">
        @include('appwebsitebuilder::partials.landing.nav._brand', ['navBrandAlignment' => 'start'])

        <div class="lp-nav-desktop min-w-0 items-center gap-3 lg:gap-5">
            @foreach ($navLinks as $link)
                @include('appwebsitebuilder::partials.landing.nav._link', ['link' => $link])
            @endforeach
            @include('appwebsitebuilder::partials.landing.nav._cta')
        </div>

        @include('appwebsitebuilder::partials.landing.nav._toggle')
    </div>

    @include('appwebsitebuilder::partials.landing.nav._mobile-panel')
</nav>