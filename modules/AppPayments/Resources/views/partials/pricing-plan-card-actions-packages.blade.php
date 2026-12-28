@php
    $isCurrentPlan = (int) ($user?->plan_id ?? 0) === (int) $plan['id'];
    $planTarget = $plan['model']->slug ?? $plan['id'];
    $ctaLabel = $isCurrentPlan
        ? __('Current plan')
        : ($plan['free_plan'] ? __('Start for Free') : __('Choose Plan'));
    $buttonBase = 'inline-flex w-full items-center justify-center rounded-[0.9rem] px-5 py-3 text-sm font-semibold transition';
    $buttonSpotlight = 'bg-gradient-to-r from-violet-500 via-indigo-500 to-cyan-500 text-white shadow-[0_16px_36px_-20px_rgba(99,102,241,0.85)] hover:from-violet-400 hover:via-indigo-400 hover:to-cyan-400';
    $buttonDefault = 'bg-emerald-500 text-white hover:bg-emerald-400';
    $buttonFree = 'border border-emerald-400/24 bg-transparent text-emerald-100 hover:bg-emerald-400/8';
    $buttonOutline = 'border border-white/16 bg-transparent text-white/88 hover:bg-white/[0.06]';
@endphp

@if ($isCurrentPlan)
    <a href="{{ route('portal.billing') }}" class="{{ $buttonBase }} {{ $buttonOutline }}">
        {{ $ctaLabel }}
    </a>
@else
    @php
        $onboardingInProgress = class_exists(\Modules\AppAgencyOnboarding\Support\AgencyOnboarding::class)
            && app(\Modules\AppAgencyOnboarding\Support\AgencyOnboarding::class)->shouldEnforce($user)
            && ! app(\Modules\AppAgencyOnboarding\Support\AgencyOnboarding::class)->isComplete($user);
        $freePlanHref = $onboardingInProgress
            ? route('portal.onboarding.plan')
            : route('portal.dashboard');
        $skipOnboardingPayment = config('modules.appagencyonboarding.skip_payment_during_onboarding', true);
        $paidPlanHref = $onboardingInProgress && ! $skipOnboardingPayment
            ? route('payment.index', ['plan' => $planTarget, 'onboarding' => 1])
            : ($onboardingInProgress && $skipOnboardingPayment
                ? route('portal.onboarding.plan')
                : route('payment.index', $planTarget));
        $href = $plan['free_plan'] ? $freePlanHref : $paidPlanHref;
    @endphp
    <a
        href="{{ $href }}"
        class="{{ $buttonBase }} {{ $plan['free_plan'] ? $buttonFree : (($isSpotlight ?? false) ? $buttonSpotlight : $buttonDefault) }}"
    >
        {{ $ctaLabel }}
    </a>
@endif