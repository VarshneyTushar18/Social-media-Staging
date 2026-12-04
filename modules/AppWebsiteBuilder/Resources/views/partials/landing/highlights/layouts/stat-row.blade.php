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