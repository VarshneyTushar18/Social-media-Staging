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