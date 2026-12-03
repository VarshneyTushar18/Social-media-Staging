@php
    if (is_array($structuredSection ?? null) && (
        ($structuredSection['headline'] ?? '') !== ''
        || ($structuredSection['items'] ?? []) !== []
        || trim((string) ($structuredSection['image_url'] ?? '')) !== ''
    )) {
        $highlights = array_replace(is_array($highlights ?? null) ? $highlights : [], $structuredSection);
    }
    $highlightsStyle = (string) ($layout['highlights'] ?? 'icon-cards');
    $promptHighlightsLayout = ($isPromptSite ?? false);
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

        @if ($highlightsStyle === 'big-numbers' && $promptHighlightsLayout)
            <ul class="lp-grid-2 mx-auto mt-8 grid max-w-4xl gap-4 sm:mt-10 sm:gap-6" role="list">
                @foreach ((array) data_get($highlights, 'items', []) as $item)
                    @php
                        $itemTitle = (string) data_get($item, 'title', '');
                        $itemDescription = (string) data_get($item, 'description', '');
                        $metric = trim((string) data_get($item, 'value', data_get($item, 'stat', data_get($item, 'metric', ''))));
                    @endphp
                    <li class="lp-highlight-big-number lp-brand-card rounded-2xl p-6 text-center shadow-sm sm:p-8">
                        @if ($metric !== '')
                            <p class="lp-highlight-metric">{{ $metric }}</p>
                        @endif
                        @if ($itemTitle !== '')
                            <h3 class="mt-2 text-base font-bold text-slate-900 sm:text-lg">{{ $itemTitle }}</h3>
                        @endif
                        @if ($itemDescription !== '')
                            <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $itemDescription }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        @elseif ($highlightsStyle === 'list-check' && $promptHighlightsLayout)
            <ul class="mx-auto mt-8 max-w-3xl space-y-4 sm:mt-10" role="list">
                @foreach ((array) data_get($highlights, 'items', []) as $item)
                    @php
                        $itemTitle = (string) data_get($item, 'title', '');
                        $itemDescription = (string) data_get($item, 'description', '');
                    @endphp
                    <li class="lp-highlight-check-item flex gap-4 rounded-xl border border-slate-200 bg-white/80 px-4 py-4 sm:px-5 sm:py-5">
                        <span class="mt-0.5 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-sm text-white" style="background: {{ $brand }};" aria-hidden="true">
                            <i class="fa-solid fa-check"></i>
                        </span>
                        <div class="min-w-0 text-left">
                            @if ($itemTitle !== '')
                                <h3 class="text-base font-semibold text-slate-900 sm:text-lg">{{ $itemTitle }}</h3>
                            @endif
                            @if ($itemDescription !== '')
                                <p @class(['text-sm leading-relaxed text-slate-600', 'mt-1' => $itemTitle !== ''])>{{ $itemDescription }}</p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @elseif ($highlightsStyle === 'stat-row')
            <div @class([
                'lp-grid-4 grid gap-4',
                'mt-8' => $highlightsImage === '',
            ])>
                @foreach ((array) data_get($highlights, 'items', []) as $item)
                    @php
                        $itemTitle = (string) data_get($item, 'title', '');
                        $itemDescription = (string) data_get($item, 'description', '');
                        $metric = trim((string) data_get($item, 'value', data_get($item, 'stat', data_get($item, 'metric', ''))));
                        $metricLooksNumeric = $metric !== ''
                            && preg_match('/^[\d\s%+\-.,]+$/', $metric) === 1;
                    @endphp
                    <div class="lp-brand-card lp-highlight-stat-card rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-sm">
                        @if ($metricLooksNumeric)
                            <p class="lp-highlight-stat-value text-3xl font-black" style="color: {{ $brand }};">{{ $metric }}</p>
                            @if ($itemTitle !== '')
                                <h3 class="mt-2 text-sm font-bold text-slate-900">{{ $itemTitle }}</h3>
                            @endif
                        @else
                            @if ($itemTitle !== '')
                                <p class="lp-highlight-stat-value text-xl font-bold leading-snug text-slate-900 sm:text-2xl">{{ $itemTitle }}</p>
                            @endif
                        @endif
                        @if ($itemDescription !== '')
                            <p class="mt-2 text-xs leading-relaxed text-slate-600 sm:text-sm">{{ $itemDescription }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        @elseif ($highlightsStyle === 'icon-cards' && $promptHighlightsLayout)
            <ul class="lp-grid-3 lp-highlight-grid mx-auto mt-8 grid gap-5 sm:mt-10 sm:gap-6">
                @foreach ((array) data_get($highlights, 'items', []) as $item)
                    @php
                        $icon = preg_replace('/[^a-z0-9-]/', '', strtolower((string) data_get($item, 'icon', 'star')));
                        if ($icon === '') {
                            $icon = 'star';
                        }
                        $itemTitle = (string) data_get($item, 'title', '');
                        $itemDescription = (string) data_get($item, 'description', '');
                    @endphp
                    <li class="lp-highlight-icon-card lp-service-card lp-brand-card flex h-full min-h-0 flex-col items-center justify-start rounded-2xl border border-slate-200 bg-white p-5 text-center shadow-sm sm:p-6">
                        <span class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-xl text-lg text-white shadow-sm" style="background: {{ $brand }};">
                            <i class="fa-solid fa-{{ $icon }}" aria-hidden="true"></i>
                        </span>
                        <h3 class="mt-4 w-full text-base font-semibold leading-snug text-slate-900 sm:text-lg">{{ $itemTitle }}</h3>
                        <p class="mt-2 w-full text-sm leading-relaxed text-slate-600">{{ $itemDescription }}</p>
                    </li>
                @endforeach
            </ul>
        @else
            <ul class="lp-grid-3 lp-service-square-grid lp-highlight-grid mx-auto mt-8 grid gap-5 sm:gap-6 sm:mt-10">
                @foreach ((array) data_get($highlights, 'items', []) as $index => $item)
                    @php
                        $defaultIcon = $highlightsStyle === 'list-check' ? 'circle-check' : 'star';
                        $icon = preg_replace('/[^a-z0-9-]/', '', strtolower((string) data_get($item, 'icon', $defaultIcon)));
                        if ($icon === '') {
                            $icon = $defaultIcon;
                        }
                        $itemTitle = (string) data_get($item, 'title', '');
                        $itemDescription = (string) data_get($item, 'description', '');
                    @endphp
                    <li class="lp-service-card lp-service-square-card lp-brand-card flex h-full min-h-0 flex-col items-center justify-start rounded-2xl border border-slate-200 bg-white p-5 text-center shadow-sm sm:p-6">
                        <span class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-xl text-lg text-white shadow-sm" style="background: {{ $brand }};">
                            <i class="fa-solid fa-{{ $icon }}" aria-hidden="true"></i>
                        </span>
                        <h3 class="mt-4 w-full text-base font-semibold leading-snug text-slate-900 sm:text-lg">{{ $itemTitle }}</h3>
                        <p class="mt-2 w-full text-sm leading-relaxed text-slate-600">{{ $itemDescription }}</p>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</section>