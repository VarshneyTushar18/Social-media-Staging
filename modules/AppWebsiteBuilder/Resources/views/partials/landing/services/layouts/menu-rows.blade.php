<ul class="mx-auto mt-8 max-w-2xl space-y-0 divide-y divide-dashed divide-slate-300">
    @foreach ((array) data_get($services, 'items', []) as $item)
        <li class="lp-service-card flex flex-wrap items-baseline justify-between gap-2 py-4">
            <h3 class="text-lg font-semibold text-slate-900">{{ data_get($item, 'title', '') }}</h3>
            <p class="text-sm text-slate-600">{{ data_get($item, 'description', '') }}</p>
        </li>
    @endforeach
</ul>