<h3 class="sr-only">{{ __('Questions and answers') }}</h3>
<div @class(['mt-10 space-y-3', 'mt-8 space-y-3' => $isSplitColumn])>
    @foreach ($faqItems as $index => $item)
        <details @class([
            'lp-brand-card group rounded-2xl border p-4 shadow-sm open:bg-white sm:p-5',
        ])>
            <summary class="flex cursor-pointer list-none items-center justify-between gap-3 text-left font-semibold text-slate-900 marker:content-none [&::-webkit-details-marker]:hidden">
                <span class="text-sm sm:text-base">{{ data_get($item, 'question', '') }}</span>
                <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white text-slate-500 shadow-sm transition group-open:rotate-180" style="color: {{ $brand }};">
                    <i class="fa-solid fa-chevron-down text-xs"></i>
                </span>
            </summary>
            <p class="mt-3 text-sm leading-relaxed text-slate-600">{{ data_get($item, 'answer', '') }}</p>
        </details>
    @endforeach
</div>