@php
    $highlightsStyle = (string) ($layout['highlights'] ?? 'icon-cards');
    $highlightsHeadline = (string) data_get($highlights, 'headline', '');
    $highlightsSubheadline = (string) data_get($highlights, 'subheadline', '');

    if ($highlightsHeadline === '') {
        $highlightsHeadline = __('Why choose :name', ['name' => $siteName]);
    }

    if ($highlightsSubheadline === '') {
        $highlightsSubheadline = __('Everything you need to grow online.');
    }
@endphp

<section id="content" class="lp-brand-section scroll-mt-16 border-y px-4 py-12 sm:px-6 sm:py-16">
    <div class="mx-auto max-w-5xl">
        @if ($highlightsStyle !== 'stat-row')
            <div class="text-center">
                <p class="text-xs font-bold uppercase tracking-widest text-slate-500">{{ __('Highlights') }}</p>
                <h2 class="mt-2 text-2xl font-bold text-slate-900 sm:text-3xl">{{ $highlightsHeadline }}</h2>
                <p class="mx-auto mt-3 max-w-2xl text-sm leading-relaxed text-slate-600 sm:text-base">{{ $highlightsSubheadline }}</p>
            </div>
        @endif

        @if ($highlightsStyle === 'stat-row')
            <div class="lp-grid-4 grid gap-4">
                @foreach ((array) data_get($highlights, 'items', []) as $index => $item)
                    <div class="lp-brand-card lp-highlight-stat-card rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-sm">
                        <p class="text-3xl font-black" style="color: {{ $brand }};">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</p>
                        <h3 class="mt-2 text-sm font-bold text-slate-900">{{ data_get($item, 'title', '') }}</h3>
                        <p class="mt-1 text-xs text-slate-600">{{ data_get($item, 'description', '') }}</p>
                    </div>
                @endforeach
            </div>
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
