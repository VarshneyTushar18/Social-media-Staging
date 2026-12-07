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