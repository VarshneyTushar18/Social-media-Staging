<div class="lp-faq-sidebyside lp-cq-split mt-10 min-w-0 gap-8 sm:mt-12">
    <div class="lp-faq-sidebyside-intro min-w-0 space-y-3">
        <p class="text-xs font-bold uppercase tracking-widest text-slate-500">{{ __('FAQ') }}</p>
        <h2 class="text-2xl font-bold text-slate-900 sm:text-3xl">{{ $faqHeadline }}</h2>
        <p class="text-sm leading-relaxed text-slate-600 sm:text-base">{{ $faqSubheadline }}</p>
    </div>
    <div class="lp-faq-sidebyside-body min-w-0">
        @include('appwebsitebuilder::partials.landing.faq.layouts.simple', [
            'faqItems' => $faqItems,
            'isSplitColumn' => true,
        ])
    </div>
</div>