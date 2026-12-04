<ul @class(['lp-grid-3', 'lp-service-square-grid', 'mx-auto', 'grid', 'gap-5', 'sm:gap-6', 'mt-8' => ! $servicesSubpage])>
    @foreach ((array) data_get($services, 'items', []) as $index => $item)
        @php
            $icon = preg_replace('/[^a-z0-9-]/', '', strtolower((string) data_get($item, 'icon', '')));
            if ($icon === '' && $servicesStyle === 'icon-row') {
                $icon = 'star';
            }
        @endphp
        <li class="lp-service-card lp-service-square-card lp-brand-card flex h-full min-h-0 flex-col items-center justify-start rounded-2xl border border-slate-200 bg-white p-5 text-center shadow-sm sm:p-6">
            @if ($icon !== '')
                <span class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-xl text-lg text-white shadow-sm" style="background: {{ $brand }};">
                    <i class="fa-solid fa-{{ $icon }}" aria-hidden="true"></i>
                </span>
            @else
                <span class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-full text-base font-bold text-white" style="background: {{ $brand }};">
                    {{ $index + 1 }}
                </span>
            @endif
            <h3 class="mt-4 w-full text-base font-semibold leading-snug text-slate-900 sm:text-lg">
                {{ data_get($item, 'title', '') }}
            </h3>
            <p class="mt-2 w-full text-sm leading-relaxed text-slate-600">
                {{ data_get($item, 'description', '') }}
            </p>
        </li>
    @endforeach
</ul>