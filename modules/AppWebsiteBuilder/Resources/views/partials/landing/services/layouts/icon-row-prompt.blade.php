<ul class="lp-grid-2 lp-service-icon-grid mx-auto mt-8 grid max-w-3xl gap-x-10 gap-y-5" role="list">
    @foreach ((array) data_get($services, 'items', []) as $item)
        @php
            $icon = preg_replace('/[^a-z0-9-]/', '', strtolower((string) data_get($item, 'icon', 'star')));
            if ($icon === '') {
                $icon = 'star';
            }
        @endphp
        <li class="lp-service-inline-row flex items-start gap-3 text-left">
            <span class="mt-0.5 inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-sm text-white" style="background: {{ $brand }};" aria-hidden="true">
                <i class="fa-solid fa-{{ $icon }}"></i>
            </span>
            <div class="min-w-0">
                <h3 class="text-base font-semibold text-slate-900">{{ data_get($item, 'title', '') }}</h3>
                <p class="mt-1 text-sm leading-relaxed text-slate-600">{{ data_get($item, 'description', '') }}</p>
            </div>
        </li>
    @endforeach
</ul>