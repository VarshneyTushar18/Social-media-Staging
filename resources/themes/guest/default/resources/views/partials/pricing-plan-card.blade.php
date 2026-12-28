@php
    $isSpotlight = $isSpotlight ?? false;
    $typeLabel = $typeLabel ?? '';
    $planDescriptionFallback = $planDescriptionFallback ?? __('A practical plan for daily publishing, media organization, team coordination, and automation.');
    $actionsView = $actionsView ?? theme_view('partials.pricing-plan-card-actions-marketing', 'guest');
    $actionContext = $actionContext ?? [];
@endphp

<article
    @isset($reveal) data-reveal @endisset
    @class([
        'guest-pricing-card nova-tilt-hover relative flex h-full flex-col rounded-[1.75rem] border p-5 md:p-6',
        'guest-pricing-card--spotlight z-10 overflow-visible lg:h-[36rem] lg:-translate-y-2 lg:scale-[1.03]' => $isSpotlight,
        'overflow-visible lg:h-[34rem] nova-card-surface border-white/8 bg-[linear-gradient(180deg,rgba(14,17,31,0.92)_0%,rgba(10,13,25,0.82)_100%)] shadow-[0_24px_60px_-42px_rgba(0,0,0,0.7)]' => ! $isSpotlight,
    ])
>
    @if ($isSpotlight)
        <div class="guest-pricing-card__frame" aria-hidden="true"></div>
        <span class="guest-pricing-card__badge absolute left-1/2 top-0 z-20 -translate-x-1/2 -translate-y-1/2">
            <i class="fa-solid fa-star text-[9px] opacity-90"></i>
            {{ __('Most popular') }}
        </span>
    @endif

    <div @class(['relative z-10 flex min-h-0 flex-1 flex-col overflow-visible', 'pt-1' => $isSpotlight])>
        <div class="flex shrink-0 items-start justify-between gap-4">
            <div class="flex flex-wrap items-center gap-2">
                <span @class([
                    'inline-flex items-center rounded-full px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.18em]',
                    'bg-violet-400/12 text-violet-100' => $isSpotlight,
                    'bg-white/[0.05] text-white/72' => ! $isSpotlight,
                ])>
                    {{ \Pricing::cardDisplayName($plan['name']) }}
                </span>
                @if (! ($plan['free_plan'] ?? false) && (int) ($plan['trial_day'] ?? 0) > 0)
                    <span class="inline-flex items-center rounded-full border border-amber-300/18 bg-amber-400/10 px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.16em] text-amber-100">
                        {{ __(':days-day trial', ['days' => (int) $plan['trial_day']]) }}
                    </span>
                @endif
            </div>
        </div>

        <div class="mt-5 shrink-0">
            <p class="text-4xl font-semibold tracking-[-0.08em] text-white md:text-5xl">
                {{ $plan['free_plan'] ? ($plan['currency_symbol'] ?: '$').'0' : ($plan['currency_symbol'] ?: '$').rtrim(rtrim(number_format((float) $plan['price'], 2), '0'), '.') }}
                <span class="text-lg font-semibold tracking-normal text-white/42">/{{ strtolower($typeLabel) }}</span>
            </p>
            <p class="mt-1.5 text-[10px] font-semibold uppercase tracking-[0.18em] text-white/38">{{ $plan['currency'] }} · {{ $plan['currency_name'] }}</p>
            <p class="mt-2 text-xs font-medium text-white/46">{{ match ((int) $plan['type']) { 2 => __('Billed yearly'), 3 => __('Pay once, use forever'), default => __('Billed monthly')} }}</p>
        </div>

        <p class="mt-4 line-clamp-2 min-h-[3.5rem] shrink-0 text-sm leading-7 text-white/56">{{ $plan['desc'] ?: $planDescriptionFallback }}</p>

        <div class="mt-5 shrink-0">
            @include($actionsView, array_merge([
                'plan' => $plan,
                'isSpotlight' => $isSpotlight,
                'typeLabel' => $typeLabel,
            ], $actionContext))
        </div>

        @include(theme_view('partials.pricing-included-heading', 'guest'))

        @include(theme_view('partials.pricing-feature-list', 'guest'), [
            'features' => $plan['features'] ?? [],
            'planPopoverScope' => (string) ($plan['id'] ?? 'plan'),
        ])
    </div>
</article>