@php
    $linkCount = count($navLinks);
    $splitAt = max(0, (int) ceil($linkCount / 2));
    $navLinksLeft = array_slice($navLinks, 0, $splitAt);
    $navLinksRight = array_slice($navLinks, $splitAt);
@endphp

<nav @class([
    'lp-site-nav lp-nav-layout-centered-logo relative sticky top-0 z-30 border-b border-slate-200/90 bg-white/95 backdrop-blur-md',
    'lp-nav-prompt-structure' => $promptNavLayout ?? false,
])>
    <div class="lp-nav-bar lp-nav-centered-bar mx-auto max-w-6xl px-3 sm:px-6">
        <div class="lp-nav-centered-mobile flex h-14 items-center justify-between gap-2 sm:h-16">
            @include('appwebsitebuilder::partials.landing.nav._brand', ['navBrandAlignment' => 'start'])
            @include('appwebsitebuilder::partials.landing.nav._toggle')
        </div>

        <div class="lp-nav-centered-desktop min-h-[3.5rem] items-center gap-4 pb-3 sm:min-h-[4rem]">
            <div class="lp-nav-centered-links-left flex min-w-0 flex-1 flex-wrap items-center justify-start gap-4 lg:gap-5">
                @foreach ($navLinksLeft as $link)
                    @include('appwebsitebuilder::partials.landing.nav._link', ['link' => $link])
                @endforeach
            </div>

            <div class="lp-nav-centered-brand shrink-0 px-4 text-center">
                @include('appwebsitebuilder::partials.landing.nav._brand', ['navBrandAlignment' => 'shrink'])
            </div>

            <div class="lp-nav-centered-links-right flex min-w-0 flex-1 flex-wrap items-center justify-end gap-4 lg:gap-5">
                @foreach ($navLinksRight as $link)
                    @include('appwebsitebuilder::partials.landing.nav._link', ['link' => $link])
                @endforeach
                @include('appwebsitebuilder::partials.landing.nav._cta')
            </div>
        </div>
    </div>

    @include('appwebsitebuilder::partials.landing.nav._mobile-panel')
</nav>