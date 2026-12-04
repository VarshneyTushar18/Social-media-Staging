<ol class="mx-auto mt-8 max-w-3xl space-y-6" role="list">
    @foreach ((array) data_get($services, 'items', []) as $index => $item)
        <li class="lp-brand-card lp-process-step flex gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:gap-6 sm:p-6">
            <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-sm font-bold text-white" style="background: {{ $brand }};">{{ $index + 1 }}</span>
            <div class="min-w-0">
                <h3 class="text-lg font-semibold text-slate-900">{{ data_get($item, 'title', '') }}</h3>
                <p class="mt-2 text-sm leading-relaxed text-slate-600 sm:text-base">{{ data_get($item, 'description', '') }}</p>
            </div>
        </li>
    @endforeach
</ol>