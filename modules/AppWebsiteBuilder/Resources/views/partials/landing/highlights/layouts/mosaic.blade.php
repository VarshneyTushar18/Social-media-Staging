<ul class="lp-highlights-mosaic lp-cq-container mx-auto mt-8 grid max-w-5xl gap-4 sm:mt-10 sm:gap-5" role="list">
    @foreach ((array) data_get($highlights, 'items', []) as $index => $item)
        @php
            $itemTitle = (string) data_get($item, 'title', '');
            $itemDescription = (string) data_get($item, 'description', '');
            $icon = preg_replace('/[^a-z0-9-]/', '', strtolower((string) data_get($item, 'icon', '')));
            $itemCount = count((array) data_get($highlights, 'items', []));
            $isFeature = $index === 0 && $itemCount >= 3;
        @endphp
        <li @class([
            'lp-highlight-mosaic-tile lp-brand-card flex min-h-0 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6',
            'lp-highlight-mosaic-tile--feature' => $isFeature,
        ])>
            @if ($icon !== '')
                <span class="mb-3 inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-sm text-white" style="background: {{ $brand }};" aria-hidden="true">
                    <i class="fa-solid fa-{{ $icon }}"></i>
                </span>
            @endif
            @if ($itemTitle !== '')
                <h3 @class([
                    'font-bold text-slate-900',
                    'text-xl sm:text-2xl' => $isFeature,
                    'text-base sm:text-lg' => ! $isFeature,
                ])>{{ $itemTitle }}</h3>
            @endif
            @if ($itemDescription !== '')
                <p @class([
                    'mt-2 leading-relaxed text-slate-600',
                    'text-base' => $isFeature,
                    'text-sm' => ! $isFeature,
                ])>{{ $itemDescription }}</p>
            @endif
        </li>
    @endforeach
</ul>