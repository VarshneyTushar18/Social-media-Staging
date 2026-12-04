<div class="relative z-[1] px-4 py-14 sm:px-6 sm:py-16">
    <div class="lp-hero-overlap mx-auto max-w-5xl space-y-6">
        <div class="max-w-xl min-w-0 space-y-4">
            @if ($tagline !== '')
                <p class="text-sm font-medium text-white/80">{{ $tagline }}</p>
            @endif
            <h1 @class([
                'text-3xl font-black leading-tight sm:text-5xl',
                'lp-hero-headline--compact' => (bool) ($heroHeadlineCompact ?? false),
            ])>
                {{ data_get($hero, 'headline', __('Welcome to :name', ['name' => $siteName])) }}
            </h1>
        </div>
        @if ($heroFeatureImage !== '')
            <div class="lp-hero-overlap-media min-w-0">
                <div class="overflow-hidden rounded-2xl border border-white/25 shadow-2xl sm:rounded-3xl sm:border-4 sm:border-white/30">
                    <img src="{{ $heroFeatureImage }}" alt="" class="lp-hero-overlap-img aspect-[4/3] w-full object-cover" loading="eager" fetchpriority="high" decoding="async" referrerpolicy="no-referrer" onerror="this.onerror=null;this.src=@js($imageFallbacks['feature'] ?? '');" />
                </div>
            </div>
        @endif
        <div class="lp-hero-overlap-copy min-w-0 space-y-4">
            @if (filled(data_get($hero, 'subheadline')))
                <p class="max-w-2xl text-sm leading-relaxed text-white/90 sm:text-base">{{ data_get($hero, 'subheadline') }}</p>
            @endif
            @if (filled(data_get($hero, 'cta_text')))
                <a href="#contact" class="lp-cta inline-flex px-6 py-3 text-sm font-semibold shadow-lg">
                    {{ data_get($hero, 'cta_text') }}
                </a>
            @endif
        </div>
    </div>
</div>