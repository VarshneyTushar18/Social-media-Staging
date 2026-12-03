@php
    $heroStyle = (string) ($layout['hero'] ?? 'split');
    $heroSkin = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($visualSkin ?? ($layout['skin'] ?? 'modern'))));
    $heroUsesDefaultOverlay = $heroSkin === '' || $heroSkin === 'modern';
@endphp

<section id="home" @class([
    'relative isolate overflow-hidden lp-brand-band text-white',
    'lp-hero-has-bg',
    'lp-hero-style-' . $heroStyle => $heroBackgroundImage !== '',
])>
    @if ($heroBackgroundImage !== '')
        <div class="lp-hero-media pointer-events-none absolute inset-0" aria-hidden="true">
            <img
                src="{{ $heroBackgroundImage }}"
                alt=""
                class="lp-hero-bg lp-hero-bg--editable h-full w-full max-h-full max-w-full"
                data-custom-fit="1"
                style="object-fit: {{ $heroBgFit ?? 'cover' }}; object-position: {{ $heroBgObjectPosition ?? 'center center' }};"
                loading="eager"
                fetchpriority="high"
                decoding="async"
                referrerpolicy="no-referrer"
                onerror="this.onerror=null;this.src=@js($imageFallbacks['hero'] ?? '');"
            />
            <div @class([
                'lp-hero-overlay absolute inset-0',
                'lp-hero-overlay--banner' => $heroStyle === 'banner',
                'lp-hero-overlay--default' => $heroStyle !== 'banner',
                'lp-hero-overlay--brand' => $heroUsesDefaultOverlay,
            ])></div>
        </div>
    @else
        <div class="absolute inset-0 lp-brand-band" aria-hidden="true"></div>
    @endif

    @if ($heroStyle === 'banner')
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
    @elseif ($heroStyle === 'center')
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
    @elseif ($heroStyle === 'overlap')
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
    @else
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
    @endif
</section>
