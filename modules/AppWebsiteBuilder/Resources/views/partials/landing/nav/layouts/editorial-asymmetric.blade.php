<nav @class([
    'lp-site-nav lp-nav-layout-editorial-asymmetric relative sticky top-0 z-30 border-b border-slate-200/90 bg-white/95 backdrop-blur-md',
    'lp-nav-prompt-structure' => $promptNavLayout ?? false,
])>
    <div class="lp-nav-bar lp-nav-editorial-shell mx-auto max-w-6xl px-3 sm:px-6">
        <div class="lp-nav-editorial-mobile flex h-14 items-center justify-between gap-2 border-b border-slate-100 sm:h-16">
            @include('appwebsitebuilder::partials.landing.nav._brand', ['navBrandAlignment' => 'start'])
            @include('appwebsitebuilder::partials.landing.nav._toggle')
        </div>

        <div class="lp-nav-editorial-desktop">
            <div class="flex items-end justify-between gap-4 py-4">
                <div class="min-w-0 max-w-xl space-y-1">
                    @include('appwebsitebuilder::partials.landing.nav._brand', ['navBrandAlignment' => 'shrink'])
                    <p class="truncate text-xs font-medium uppercase tracking-[0.2em] text-slate-500">
                        {{ __('Explore the site') }}
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 py-3">
                <div class="lp-nav-desktop flex min-w-0 flex-wrap items-center gap-4 lg:gap-6">
                    @foreach ($navLinks as $link)
                        @include('appwebsitebuilder::partials.landing.nav._link', ['link' => $link, 'linkClassSize' => 'text-sm tracking-wide'])
                    @endforeach
                </div>
                @include('appwebsitebuilder::partials.landing.nav._cta', [
                    'ctaClassList' => ['lp-nav-desktop-cta inline-flex rounded-lg px-4 py-2.5 text-sm'],
                ])
            </div>
        </div>
    </div>

    @include('appwebsitebuilder::partials.landing.nav._mobile-panel')
</nav>