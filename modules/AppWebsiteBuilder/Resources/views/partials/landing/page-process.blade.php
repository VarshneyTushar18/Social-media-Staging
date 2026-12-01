@php
    $steps = \Modules\AppWebsiteBuilder\Support\WebsiteSubpageLayout::processSteps($content);
@endphp

<section class="lp-brand-section scroll-mt-16 border-b px-4 py-12 sm:px-6 sm:py-16">
    <div class="mx-auto max-w-5xl">
        <div class="text-center">
            <p class="text-xs font-bold uppercase tracking-widest text-slate-500">{{ __('How it works') }}</p>
            <h2 class="mt-2 text-2xl font-bold text-slate-900 sm:text-3xl">{{ __('Our process') }}</h2>
        </div>
        <ol class="lp-grid-3 lp-service-square-grid mt-8 grid list-none gap-5 p-0 sm:mt-10 sm:gap-6">
            @foreach ($steps as $index => $step)
                <li class="lp-service-card lp-service-square-card lp-brand-card flex h-full min-h-0 flex-col items-center justify-start rounded-2xl border border-slate-200 bg-white p-5 text-center shadow-sm sm:p-6">
                    <span class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-full text-base font-bold text-white shadow-sm" style="background: {{ $brand }};">{{ $index + 1 }}</span>
                    <h3 class="mt-4 w-full text-base font-semibold leading-snug text-slate-900 sm:text-lg">{{ $step['title'] }}</h3>
                    @if (($step['description'] ?? '') !== '')
                        <p class="mt-2 w-full text-sm leading-relaxed text-slate-600">{{ $step['description'] }}</p>
                    @endif
                </li>
            @endforeach
        </ol>
    </div>
</section>