<div class="relative z-[1] px-4 py-14 sm:px-6 sm:py-20 lg:py-28">
    <div class="mx-auto max-w-3xl space-y-5 text-center">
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
            <p class="mx-auto max-w-2xl text-sm leading-relaxed text-white/85 sm:text-base">{{ data_get($hero, 'subheadline') }}</p>
        @endif
        @if (filled(data_get($hero, 'cta_text')))
            <a href="#contact" class="lp-cta inline-flex px-6 py-3 text-sm font-semibold shadow-lg">
                {{ data_get($hero, 'cta_text') }}
            </a>
        @endif
    </div>
</div>