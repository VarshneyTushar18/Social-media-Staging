<div class="relative z-[1] px-4 py-14 sm:px-6 sm:py-20 lg:py-24">
    <div class="lp-hero-asymmetric mx-auto max-w-6xl min-w-0">
        <div class="lp-hero-asymmetric-copy space-y-5">
            @if ($tagline !== '')
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-white/75 sm:text-sm">{{ $tagline }}</p>
            @endif
            <h1 @class([
                'lp-hero-asymmetric-headline max-w-xl text-3xl font-bold leading-[1.08] tracking-tight sm:text-4xl lg:text-5xl xl:text-[2.75rem]',
                'lp-hero-headline--compact' => (bool) ($heroHeadlineCompact ?? false),
            ])>
                {{ data_get($hero, 'headline', __('Welcome to :name', ['name' => $siteName])) }}
            </h1>
            @if (filled(data_get($hero, 'subheadline')))
                <p class="max-w-md text-sm leading-relaxed text-white/88 sm:text-base">
                    {{ data_get($hero, 'subheadline') }}
                </p>
            @endif
            @if (filled(data_get($hero, 'cta_text')))
                <div class="pt-1">
                    <a href="#contact" class="lp-cta inline-flex px-7 py-3 text-sm font-semibold shadow-lg sm:px-8 sm:py-3.5">
                        {{ data_get($hero, 'cta_text') }}
                    </a>
                </div>
            @endif
        </div>

        @if ($heroFeatureImage !== '')
            <div class="lp-hero-asymmetric-media min-w-0">
                <div class="lp-hero-asymmetric-frame overflow-hidden rounded-2xl border border-white/25 shadow-2xl sm:rounded-3xl">
                    <img
                        src="{{ $heroFeatureImage }}"
                        alt=""
                        class="lp-hero-asymmetric-img aspect-[4/5] w-full object-cover sm:aspect-[5/6] lg:aspect-[3/4]"
                        loading="eager"
                        fetchpriority="high"
                        decoding="async"
                        referrerpolicy="no-referrer"
                        onerror="this.onerror=null;this.src=@js($imageFallbacks['feature'] ?? '');"
                    />
                </div>
            </div>
        @else
            <div class="lp-hero-asymmetric-media lp-hero-asymmetric-media--empty min-w-0" aria-hidden="true"></div>
        @endif
    </div>
</div>