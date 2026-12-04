<div class="relative z-[1] px-4 py-20 sm:px-6 sm:py-20 lg:py-24">
    <div class="mx-auto max-w-4xl space-y-4">
        @if ($tagline !== '')
            <p class="text-sm font-semibold uppercase tracking-widest text-white/75">{{ $tagline }}</p>
        @endif
        <h1 @class([
            'text-3xl font-bold leading-tight sm:text-5xl lg:text-6xl',
            'lp-hero-headline--compact' => (bool) ($heroHeadlineCompact ?? false),
        ])>
            {{ data_get($hero, 'headline', __('Welcome to :name', ['name' => $siteName])) }}
        </h1>
        @if (filled(data_get($hero, 'subheadline')))
            <p class="max-w-2xl text-base leading-relaxed text-white/85">{{ data_get($hero, 'subheadline') }}</p>
        @endif
        @if (filled(data_get($hero, 'cta_text')))
            <a href="#contact" class="lp-cta inline-flex px-8 py-3.5 text-sm font-semibold shadow-lg">
                {{ data_get($hero, 'cta_text') }}
            </a>
        @endif
    </div>
</div>