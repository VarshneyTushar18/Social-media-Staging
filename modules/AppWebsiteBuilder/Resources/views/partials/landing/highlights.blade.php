@php
    use Modules\AppWebsiteBuilder\Support\WebsiteCompositionRender;

    if (is_array($structuredSection ?? null) && (
        ($structuredSection['headline'] ?? '') !== ''
        || ($structuredSection['items'] ?? []) !== []
        || trim((string) ($structuredSection['image_url'] ?? '')) !== ''
    )) {
        $highlights = array_replace(is_array($highlights ?? null) ? $highlights : [], $structuredSection);
    }
    $promptHighlightsLayout = (bool) ($isPromptSite ?? false);
    $designPhase3Highlights = (bool) ($designPhase3 ?? false);
    $highlightsStyle = $promptHighlightsLayout
        ? WebsiteCompositionRender::effectiveHighlightsLayout(
            is_array($layout ?? null) ? $layout : [],
            $designPhase3Highlights,
        )
        : (string) ($layout['highlights'] ?? 'icon-cards');
    $highlightsHeadline = (string) data_get($highlights, 'headline', '');
    $highlightsSubheadline = (string) data_get($highlights, 'subheadline', '');
    $highlightsImage = trim((string) data_get($highlights, 'image_url', ''));
    $highlightsImageAlt = trim((string) data_get($highlights, 'image_alt', $highlightsHeadline !== '' ? $highlightsHeadline : $siteName));
    $visualSeparateFromServices = (bool) ($visualSeparateFromServices ?? false);

    if ($highlightsHeadline === '') {
        $highlightsHeadline = __('Why choose :name', ['name' => $siteName]);
    }

    if ($highlightsSubheadline === '') {
        $highlightsSubheadline = __('Everything you need to grow online.');
    }

    $highlightsLayoutPartial = match (true) {
        $highlightsStyle === 'big-numbers' && $promptHighlightsLayout => 'big-numbers',
        $highlightsStyle === 'list-check' && $promptHighlightsLayout => 'list-check',
        $highlightsStyle === 'stat-row' => 'stat-row',
        $highlightsStyle === 'icon-cards' && $promptHighlightsLayout => 'icon-cards',
        $highlightsStyle === 'mosaic' && $promptHighlightsLayout => 'mosaic',
        $highlightsStyle === 'quote-wall' && $promptHighlightsLayout => 'quote-wall',
        default => 'legacy-square-grid',
    };

@endphp

<section id="content" @class([
    'scroll-mt-16 border-y px-4 py-12 sm:px-6 sm:py-16',
    'lp-brand-section' => ($sectionBackgroundClasses ?? '') === '',
    'lp-highlights-layout-'.$highlightsStyle => $promptHighlightsLayout,
    'lp-highlights-after-card-services' => $promptHighlightsLayout && $visualSeparateFromServices,
    $sectionBackgroundClasses ?? '',
])>
    <div class="mx-auto max-w-5xl">
        @if ($highlightsStyle !== 'stat-row')
            <div class="text-center">
                <p class="text-xs font-bold uppercase tracking-widest text-slate-500">{{ __('Highlights') }}</p>
                <h2 class="mt-2 text-2xl font-bold text-slate-900 sm:text-3xl">{{ $highlightsHeadline }}</h2>
                <p class="mx-auto mt-3 max-w-2xl text-sm leading-relaxed text-slate-600 sm:text-base">{{ $highlightsSubheadline }}</p>
            </div>
        @endif

        @if ($highlightsImage !== '')
            @include('appwebsitebuilder::partials.landing.section-inline-image', [
                'imageUrl' => $highlightsImage,
                'imageAlt' => $highlightsImageAlt,
                'aspectClass' => 'aspect-[21/9]',
                'wrapperClass' => $highlightsStyle === 'stat-row' ? 'mb-8' : 'mx-auto mb-8 mt-8 max-w-4xl',
                'fallbackKey' => 'service',
            ])
        @endif

        @include('appwebsitebuilder::partials.landing.highlights.layouts.'.$highlightsLayoutPartial)
    </div>
</section>