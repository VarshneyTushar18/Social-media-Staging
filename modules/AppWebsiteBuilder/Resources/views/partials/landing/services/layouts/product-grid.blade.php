<ul class="lp-grid-2 mt-8 grid gap-6">
    @foreach ((array) data_get($services, 'items', []) as $item)
        @php $itemImage = (string) data_get($item, 'image_url', ''); @endphp
        <li class="lp-service-card lp-brand-card overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-md">
            @if ($itemImage !== '')
                <img src="{{ $itemImage }}" alt="" class="aspect-[16/9] w-full object-cover object-top" loading="lazy" referrerpolicy="no-referrer" decoding="async" onerror="this.onerror=null;this.src=@js($imageFallbacks['service'] ?? '');" />
            @endif
            <div class="p-5">
                <h3 class="text-lg font-bold text-slate-900">{{ data_get($item, 'title', '') }}</h3>
                <p class="mt-2 text-sm text-slate-600">{{ data_get($item, 'description', '') }}</p>
            </div>
        </li>
    @endforeach
</ul>