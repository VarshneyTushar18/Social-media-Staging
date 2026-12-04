<div class="lp-hero-fullscreen-inner relative z-[1] flex min-h-[min(72vh,42rem)] w-full min-w-0 flex-col justify-end px-4 pb-10 pt-16 sm:px-6 sm:pb-14 sm:pt-20">
    <div class="lp-hero-fullscreen-copy mx-auto w-full max-w-5xl space-y-5 sm:space-y-6">
        @if ($tagline !== '')
            <p class="lp-hero-fullscreen-tagline text-xs font-semibold uppercase tracking-[0.2em] text-white/80 sm:text-sm">
                {{ $tagline }}
            </p>
        @endif
        <h1 @class([
            'lp-hero-fullscreen-headline max-w-4xl text-4xl font-bold leading-[1.05] tracking-tight text-white sm:text-5xl lg:text-6xl xl:text-7xl',
            'lp-hero-headline--compact' => (bool) ($heroHeadlineCompact ?? false),
        ])>
            {{ data_get($hero, 'headline', __('Welcome to :name', ['name' => $siteName])) }}
        </h1>
        @if (filled(data_get($hero, 'subheadline')))
            <p class="lp-hero-fullscreen-sub max-w-2xl text-base leading-relaxed text-white/90 sm:text-lg">
                {{ data_get($hero, 'subheadline') }}
            </p>
        @endif
        @if (filled(data_get($hero, 'cta_text')))
            <div class="flex flex-wrap items-center gap-3 pt-1">
                <a href="#contact" class="lp-cta lp-hero-fullscreen-cta inline-flex px-8 py-3.5 text-sm font-semibold shadow-xl sm:text-base">
                    {{ data_get($hero, 'cta_text') }}
                </a>
            </div>
        @endif
    </div>
</div>