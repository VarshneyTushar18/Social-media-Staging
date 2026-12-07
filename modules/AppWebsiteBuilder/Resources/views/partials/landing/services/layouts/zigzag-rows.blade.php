<ul class="lp-services-zigzag mx-auto mt-10 max-w-5xl space-y-12 sm:space-y-16" role="list">
    @foreach ((array) data_get($services, 'items', []) as $index => $item)
        @php
            $itemImage = trim((string) data_get($item, 'image_url', ''));
            $reverse = ($index % 2) === 1;
        @endphp
        <li @class([
            'lp-service-zigzag-row lp-cq-split min-w-0',
            'lp-service-zigzag-row--reverse' => $reverse && $itemImage !== '',
            'lp-service-zigzag-row--copy-only' => $itemImage === '',
        ])>
            <div class="lp-service-zigzag-copy min-w-0 space-y-4">
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-slate-500">
                    {{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}
                </p>
                <h3 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                    {{ data_get($item, 'title', '') }}
                </h3>
                <p class="max-w-xl text-base leading-relaxed text-slate-600 sm:text-lg">
                    {{ data_get($item, 'description', '') }}
                </p>
            </div>
            @if ($itemImage !== '')
                <div class="lp-service-zigzag-media min-w-0">
                    <img
                        src="{{ $itemImage }}"
                        alt=""
                        class="lp-service-zigzag-img aspect-[5/4] w-full rounded-2xl object-cover shadow-lg sm:aspect-[4/3] lg:aspect-[16/10]"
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