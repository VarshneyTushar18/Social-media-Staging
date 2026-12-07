{{-- Uses item title + description as typographic statements only (schema has no quote attribution). --}}
<ul class="lp-highlights-quote-wall mx-auto mt-8 max-w-4xl space-y-10 sm:mt-12 sm:space-y-12" role="list">
    @foreach ((array) data_get($highlights, 'items', []) as $item)
        @php
            $itemTitle = trim((string) data_get($item, 'title', ''));
            $itemDescription = trim((string) data_get($item, 'description', ''));
        @endphp
        @if ($itemTitle === '' && $itemDescription === '')
            @continue
        @endif
        <li class="lp-highlight-quote-wall-item min-w-0 border-l-4 pl-5 sm:pl-6" style="border-color: {{ $brand }};">
            @if ($itemTitle !== '')
                <p class="lp-highlight-quote-statement text-xl font-semibold leading-snug text-slate-900 sm:text-2xl lg:text-3xl">
                    {{ $itemTitle }}
                </p>
            @endif
            @if ($itemDescription !== '')
                <p class="mt-3 text-sm leading-relaxed text-slate-600 sm:text-base">{{ $itemDescription }}</p>
            @endif
        </li>
    @endforeach
</ul>