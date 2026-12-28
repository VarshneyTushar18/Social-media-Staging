@php
    $isCurrentPlan = (int) ($user?->plan_id ?? 0) === (int) $plan['id'];
    $planTarget = $plan['model']->slug ?? $plan['id'];
    $ctaLabel = $isCurrentPlan
        ? __('Continue')
        : ($plan['free_plan'] ? __('Start for Free') : __('Choose Plan'));
    $skipPayment = config('modules.appagencyonboarding.skip_payment_during_onboarding', true);
    $buttonBase = 'inline-flex w-full items-center justify-center rounded-[0.9rem] px-5 py-3 text-sm font-semibold transition';
    $buttonSpotlight = 'bg-gradient-to-r from-violet-500 via-indigo-500 to-cyan-500 text-white shadow-[0_16px_36px_-20px_rgba(99,102,241,0.85)] hover:from-violet-400 hover:via-indigo-400 hover:to-cyan-400';
    $buttonDefault = 'bg-emerald-500 text-white hover:bg-emerald-400';
    $buttonFree = 'border border-emerald-400/24 bg-transparent text-emerald-100 hover:bg-emerald-400/8';
    $buttonOutline = 'border border-white/16 bg-transparent text-white/88 hover:bg-white/[0.06]';
@endphp

@if ($isCurrentPlan)
    <form action="{{ route('portal.onboarding.plan.store') }}" method="post">
        @csrf
        <input type="hidden" name="action" value="continue">
        <button type="submit" class="{{ $buttonBase }} {{ $buttonOutline }}">
            {{ $ctaLabel }}
        </button>
    </form>
@elseif ($plan['free_plan'])
    <form action="{{ route('portal.onboarding.plan.store') }}" method="post">
        @csrf
        <input type="hidden" name="plan_id" value="{{ (int) $plan['id'] }}">
        <input type="hidden" name="require_free" value="1">
        <button type="submit" class="{{ $buttonBase }} {{ $buttonFree }}">
            {{ $ctaLabel }}
        </button>
    </form>
@elseif ($skipPayment)
    <form action="{{ route('portal.onboarding.plan.store') }}" method="post">
        @csrf
        <input type="hidden" name="plan_id" value="{{ (int) $plan['id'] }}">
        <input type="hidden" name="require_free" value="0">
        <button
            type="submit"
            class="{{ $buttonBase }} {{ ($isSpotlight ?? false) ? $buttonSpotlight : $buttonDefault }}"
        >
            {{ $ctaLabel }}
        </button>
    </form>
@else
    <a
        href="{{ route('payment.index', ['plan' => $planTarget, 'onboarding' => 1]) }}"
        class="{{ $buttonBase }} {{ ($isSpotlight ?? false) ? $buttonSpotlight : $buttonDefault }}"
    >
        {{ $ctaLabel }}
    </a>
@endif