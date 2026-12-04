<dl @class(['mt-10 space-y-8', 'mt-8 space-y-6' => $isSplitColumn])>
    @foreach ($faqItems as $item)
        <div>
            <dt class="text-base font-semibold text-slate-900">{{ data_get($item, 'question', '') }}</dt>
            <dd class="mt-2 text-sm leading-relaxed text-slate-600">{{ data_get($item, 'answer', '') }}</dd>
        </div>
    @endforeach
</dl>