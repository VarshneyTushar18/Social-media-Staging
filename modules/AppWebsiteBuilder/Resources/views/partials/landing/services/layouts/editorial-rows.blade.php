<ul class="lp-services-editorial mx-auto mt-10 max-w-4xl space-y-14 sm:space-y-16" role="list">
    @foreach ((array) data_get($services, 'items', []) as $index => $item)
        @php
            $itemImage = trim((string) data_get($item, 'image_url', ''));
            $label = str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
        @endphp
        <li class="lp-service-editorial-row lp-cq-split min-w-0 border-t border-slate-200/80 pt-10 first:border-t-0 first:pt-0">
            <div class="lp-service-editorial-main min-w-0">
                <div class="flex flex-wrap items-baseline gap-x-4 gap-y-2">
                    <span class="lp-service-editorial-index text-3xl font-black tabular-nums leading-none sm:text-4xl" style="color: {{ $brand }};">
                        {{ $label }}
                    </span>
                    <h3 class="text-xl font-semibold text-slate-900 sm:text-2xl">
                        {{ data_get($item, 'title', '') }}
                    </h3>
                </div>
                <p class="mt-4 max-w-2xl text-base leading-relaxed text-slate-600 sm:mt-5 sm:text-lg">
                    {{ data_get($item, 'description', '') }}
                </p>
            </div>
            @if ($itemImage !== '')
                <div class="lp-service-editorial-thumb min-w-0 shrink-0">
                    <img
                        src="{{ $itemImage }}"
                        alt=""
                        class="aspect-[4/3] w-full max-w-[14rem] rounded-xl object-cover shadow-md sm:max-w-[16rem]"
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