@php
    use Modules\AppWebsiteBuilder\Support\WebsiteCompositionRender;

    $promptFaqLayout = (bool) ($isPromptSite ?? false);
    $faqStyle = $promptFaqLayout
        ? WebsiteCompositionRender::effectiveFaqLayout(is_array($layout ?? null) ? $layout : [])
        : (string) ($layout['faq'] ?? 'accordion');
    $faqHeadline = (string) data_get($faq, 'headline', '');
    $faqSubheadline = (string) data_get($faq, 'subheadline', '');
    $sectionLayout = (string) ($sectionLayout ?? 'standalone');
    $isSplitColumn = $sectionLayout === 'split-column';

    if ($faqHeadline === '') {
        $faqHeadline = __('Frequently asked questions');
    }

    if ($faqSubheadline === '') {
        $faqSubheadline = __('Quick answers about how we work.');
    }

    $faqItems = (array) data_get($faq, 'items', []);

  $faqLayoutPartial = match (true) {
        $isSplitColumn => $faqStyle === 'simple' ? 'simple' : 'accordion',
        $faqStyle === 'side-by-side' => 'side-by-side',
        $faqStyle === 'sticky-toc' => 'sticky-toc',
        $faqStyle === 'simple' => 'simple',
        default => 'accordion',
    };

    $faqShowsHeaderInLayout = ! in_array($faqLayoutPartial, ['side-by-side'], true);
@endphp

@if (! $isSplitColumn)
<section id="faq" @class([
    'scroll-mt-16 border-b px-4 py-12 sm:px-6 sm:py-16',
    'lp-faq-layout-'.$faqStyle => $promptFaqLayout,
    $sectionBackgroundClasses ?? '',
    'border-slate-100 bg-white' => ($sectionBackgroundClasses ?? '') === '',
])>
@endif
    <div @class([
        'mx-auto' => ! $isSplitColumn,
        'max-w-3xl' => ! $isSplitColumn && ! in_array($faqStyle, ['side-by-side', 'sticky-toc'], true),
        'max-w-6xl' => ! $isSplitColumn && in_array($faqStyle, ['side-by-side', 'sticky-toc'], true),
        'min-w-0' => $isSplitColumn,
    ])>
        @if ($faqShowsHeaderInLayout)
            <div @class(['text-center' => ! $isSplitColumn, 'text-left' => $isSplitColumn])>
                <p class="text-xs font-bold uppercase tracking-widest text-slate-500">{{ __('FAQ') }}</p>
                <h2 class="mt-2 text-2xl font-bold text-slate-900 sm:text-3xl">{{ $faqHeadline }}</h2>
                <p @class([
                    'mt-3 text-sm leading-relaxed text-slate-600 sm:text-base',
                    'mx-auto max-w-2xl' => ! $isSplitColumn,
                ])>{{ $faqSubheadline }}</p>
            </div>
        @endif

        @include('appwebsitebuilder::partials.landing.faq.layouts.'.$faqLayoutPartial)
    </div>
@if (! $isSplitColumn)
</section>
@endif