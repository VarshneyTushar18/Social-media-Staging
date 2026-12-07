<ul class="lp-grid-3 mx-auto mt-8 grid gap-5">
    @foreach ((array) data_get($services, 'items', []) as $item)
        @php
            $icon = preg_replace('/[^a-z0-9-]/', '', strtolower((string) data_get($item, 'icon', 'star')));
            if ($icon === '') {
                $icon = 'star';
            }
            $itemImage = (string) data_get($item, 'image_url', '');
        @endphp
        <li class="lp-service-card lp-brand-card overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            @if ($itemImage !== '')
                <img src="{{ $itemImage }}" alt="" class="aspect-[16/9] w-full object-cover object-top" loading="lazy" referrerpolicy="no-referrer" decoding="async" onerror="this.onerror=null;this.src=@js($imageFallbacks['service'] ?? '');" />
            @endif
            <div class="space-y-2 p-4 sm:p-5">
                <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-sm text-white" style="background: {{ $brand }};">
                    <i class="fa-solid fa-{{ $icon }}"></i>
                </span>
                <h3 class="text-base font-semibold text-slate-900 sm:text-lg">{{ data_get($item, 'title', '') ?: __('Service') }}</h3>
                <p class="text-sm leading-relaxed text-slate-600">{{ data_get($item, 'description', '') }}</p>
            </div>
        </li>
    @endforeach
</ul>