{{-- Question list navigation only; schema has no FAQ categories. --}}
<div class="lp-faq-sticky-toc mt-10 min-w-0 sm:mt-12">
    <div class="lp-faq-sticky-toc__grid gap-8 lg:gap-10">
        <nav class="lp-faq-sticky-toc__nav min-w-0" aria-label="{{ __('FAQ questions') }}">
            <p class="mb-3 text-xs font-bold uppercase tracking-widest text-slate-500">{{ __('Questions') }}</p>
            <ol class="space-y-2 text-sm" role="list">
                @foreach ($faqItems as $index => $item)
                    @php $q = trim((string) data_get($item, 'question', '')); @endphp
                    @if ($q === '')
                        @continue
                    @endif
                    <li>
                        <a href="#faq-item-{{ $index }}" class="lp-faq-toc-link block rounded-lg px-2 py-1.5 text-slate-700 hover:bg-slate-100">
                            {{ $q }}
                        </a>
                    </li>
                @endforeach
            </ol>
        </nav>
        <div class="lp-faq-sticky-toc__content min-w-0 space-y-6">
            @foreach ($faqItems as $index => $item)
                <article id="faq-item-{{ $index }}" class="lp-faq-sticky-item scroll-mt-24 border-b border-slate-200 pb-6 last:border-b-0">
                    <h3 class="text-base font-semibold text-slate-900 sm:text-lg">{{ data_get($item, 'question', '') }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ data_get($item, 'answer', '') }}</p>
                </article>
            @endforeach
        </div>
    </div>
</div>