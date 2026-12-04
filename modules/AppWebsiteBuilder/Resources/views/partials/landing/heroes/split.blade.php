<div class="relative z-[1] px-4 py-14 sm:px-6 sm:py-20 lg:py-24">
    <div class="lp-grid-2 mx-auto grid max-w-5xl gap-8">
        <div class="space-y-5">
            @if ($tagline !== '')
                <p class="text-sm font-medium text-white/75">{{ $tagline }}</p>
            @endif
            <h1 @class([
                'text-3xl font-bold leading-tight sm:text-4xl lg:text-5xl',
                'lp-hero-headline--compact' => (bool) ($heroHeadlineCompact ?? false),
            ])>
                {{ data_get($hero, 'headline', __('Welcome to :name', ['name' => $siteName])) }}
            </h1>
            @if (filled(data_get($hero, 'subheadline')))
                <p class="max-w-xl text-sm leading-relaxed text-white/85 sm:text-base">{{ data_get($hero, 'subheadline') }}</p>
            @endif
            @if (filled(data_get($hero, 'cta_text')))
                <a href="#contact" class="lp-cta inline-flex px-6 py-3 text-sm font-semibold shadow-lg">
                    {{ data_get($hero, 'cta_text') }}
                </a>
            @endif
        </div>
        @if ($heroFeatureImage !== '')
            <div class="lp-hero-aside overflow-hidden rounded-2xl border border-white/20 shadow-2xl">
                <img src="{{ $heroFeatureImage }}" alt="" class="aspect-[4/3] w-full object-cover lg:aspect-square" loading="eager" fetchpriority="high" decoding="async" referrerpolicy="no-referrer" onerror="this.onerror=null;this.src=@js($imageFallbacks['feature'] ?? '');" />
            </div>
        @endif
    </div>
</div>