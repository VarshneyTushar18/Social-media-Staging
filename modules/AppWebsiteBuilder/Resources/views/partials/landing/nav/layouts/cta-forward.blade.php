<nav @class([
    'lp-site-nav lp-nav-layout-cta-forward relative sticky top-0 z-30 border-b border-slate-200/90 bg-white/95 backdrop-blur-md',
    'lp-nav-prompt-structure' => $promptNavLayout ?? false,
])>
    <div class="lp-nav-bar lp-nav-cta-forward-bar flex h-14 items-center justify-between gap-2 px-3 sm:h-16 sm:gap-4 sm:px-6">
        @include('appwebsitebuilder::partials.landing.nav._brand', ['navBrandAlignment' => 'start'])

        <div class="lp-nav-cta-forward-desktop min-w-0 flex-1 items-center justify-end gap-4 sm:gap-6">
            <div class="lp-nav-cta-forward-links flex min-w-0 flex-wrap items-center justify-end gap-4 lg:max-w-md lg:gap-5">
                @foreach (array_slice($navLinks, 0, 3) as $link)
                    @include('appwebsitebuilder::partials.landing.nav._link', ['link' => $link])
                @endforeach
            </div>
            @include('appwebsitebuilder::partials.landing.nav._cta', [
                'ctaClassList' => [
                    'lp-nav-cta-forward-primary lp-nav-desktop-cta inline-flex rounded-full px-5 py-2.5 text-sm sm:px-6 sm:text-base',
                ],
            ])
        </div>

        @include('appwebsitebuilder::partials.landing.nav._toggle')
    </div>

    @include('appwebsitebuilder::partials.landing.nav._mobile-panel')
</nav>