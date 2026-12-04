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