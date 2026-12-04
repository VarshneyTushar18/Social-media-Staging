<ul class="lp-services-bento lp-cq-container mx-auto mt-8 max-w-5xl" role="list">
    @foreach ((array) data_get($services, 'items', []) as $index => $item)
        @php
            $itemImage = trim((string) data_get($item, 'image_url', ''));
            $wide = $index === 0 && count((array) data_get($services, 'items', [])) >= 3;
        @endphp
        <li @class([
            'lp-service-bento-tile lp-brand-card flex min-h-0 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm',
            'lp-service-bento-tile--wide' => $wide,
        ])>
            @if ($itemImage !== '')
                <img src="{{ $itemImage }}" alt="" class="aspect-[16/10] w-full object-cover" loading="lazy" decoding="async" referrerpolicy="no-referrer" onerror="this.remove()" />
            @endif
            <div class="flex flex-1 flex-col p-4 sm:p-5">
                <h3 class="text-base font-semibold text-slate-900 sm:text-lg">{{ data_get($item, 'title', '') }}</h3>
                <p class="mt-2 flex-1 text-sm leading-relaxed text-slate-600">{{ data_get($item, 'description', '') }}</p>
            </div>
        </li>
    @endforeach
</ul>