<ul class="mx-auto mt-8 max-w-4xl divide-y divide-slate-200" role="list">
    @foreach ((array) data_get($services, 'items', []) as $index => $item)
        @php
            $icon = preg_replace('/[^a-z0-9-]/', '', strtolower((string) data_get($item, 'icon', '')));
            $itemImage = trim((string) data_get($item, 'image_url', ''));
            $reverse = ($index % 2) === 1;
        @endphp
        <li @class([
            'lp-service-feature-row lp-cq-split grid gap-6 py-8 sm:gap-8',
            'border-t border-slate-200 first:border-t-0' => true,
            'lp-service-feature-row--has-media' => $itemImage !== '',
            'lp-service-feature-row--reverse' => $reverse && $itemImage !== '',
        ])>
            <div class="lp-service-feature-copy min-w-0 space-y-3">
                <div class="flex items-start gap-4">
                    <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-base font-bold text-white shadow-sm" style="background: {{ $brand }};">
                        @if ($icon !== '')
                            <i class="fa-solid fa-{{ $icon }}" aria-hidden="true"></i>
                        @else
                            {{ $index + 1 }}
                        @endif
                    </span>
                    <div class="min-w-0">
                        <h3 class="text-lg font-semibold text-slate-900 sm:text-xl">{{ data_get($item, 'title', '') }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600 sm:text-base">{{ data_get($item, 'description', '') }}</p>
                    </div>
                </div>
            </div>
            @if ($itemImage !== '')
                <div class="lp-service-feature-media min-w-0">
                    <img
                        src="{{ $itemImage }}"
                        alt=""
                        class="aspect-[4/3] w-full rounded-2xl object-cover object-center shadow-md"
                        loading="lazy"
                        referrerpolicy="no-referrer"
                        decoding="async"
                        onerror="this.onerror=null;this.src=@js($imageFallbacks['service'] ?? '');"
                    />
                </div>
            @endif
        </li>
    @endforeach
</ul>