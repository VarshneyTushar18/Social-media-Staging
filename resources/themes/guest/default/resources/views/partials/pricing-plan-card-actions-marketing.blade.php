@php
    $planTarget = $plan['model']->slug ?? $plan['id'];
    $signupEnabled = $signupEnabled ?? (function_exists('auth_signup_enabled') ? auth_signup_enabled() : true);
@endphp

<a href="{{ $plan['free_plan'] ? (auth()->check() ? route('portal.dashboard') : ($signupEnabled ? route('register') : route('login'))) : route('payment.index', $planTarget) }}" @class([
    'inline-flex w-full items-center justify-center rounded-[0.9rem] px-5 py-3 text-sm font-semibold transition',
    'border border-emerald-400/24 bg-transparent text-emerald-100 hover:bg-emerald-400/8' => $plan['free_plan'],
    'bg-gradient-to-r from-violet-500 via-indigo-500 to-cyan-500 text-white shadow-[0_16px_36px_-20px_rgba(99,102,241,0.85)] hover:from-violet-400 hover:via-indigo-400 hover:to-cyan-400' => ! $plan['free_plan'] && $isSpotlight,
    'bg-emerald-500 text-white hover:bg-emerald-400' => ! $plan['free_plan'] && ! $isSpotlight,
])>
    {{ $plan['free_plan'] ? __('Start for Free') : __('Choose Plan') }}
</a>