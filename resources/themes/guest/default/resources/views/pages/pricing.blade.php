@php
    $pricing = \Pricing::plansWithFeatures();
    $planTypes = collect(\Plan::getTypes())->filter(fn ($label, $key) => ! empty($pricing[$key] ?? []));
    $defaultType = (int) ($planTypes->keys()->first() ?? 1);
    $signupEnabled = auth_signup_enabled();
@endphp

@component(theme_view('layouts.marketing', 'guest'), ['pageTitle' => $pageTitle])
    <section x-data="{ type: {{ $defaultType }} }" class="guest-marketing-shell guest-section-space mx-auto px-6 pt-6 lg:px-12">
        <div class="mx-auto max-w-4xl text-center">
            <span data-reveal class="inline-flex items-center rounded-full border border-emerald-400/14 bg-emerald-400/10 px-4 py-2 text-xs font-semibold uppercase tracking-[0.22em] text-emerald-100/90">
                <i class="fa-solid fa-circle-check mr-2"></i>
                {{ __('Pricing built for StackPosts growth') }}
            </span>
            <h1 data-reveal class="nova-stagger-1 mx-auto mt-6 max-w-4xl text-4xl font-semibold tracking-[-0.06em] text-white md:text-6xl">
                {{ __('Pick the plan that matches your publishing volume and team size.') }}
            </h1>
            <p data-reveal class="nova-stagger-2 mx-auto mt-6 max-w-3xl text-base leading-8 text-white/56 md:text-lg">
                {{ __('Clean pricing, scalable automation, and enough workspace depth to run scheduling, content workflows, media operations, and reporting from one place.') }}
            </p>

            @if ($planTypes->isNotEmpty())
                <div data-reveal class="nova-stagger-3 mt-10 flex justify-center">
                    <div class="nova-soft-surface inline-flex items-center gap-1 rounded-full border border-white/10 bg-white/[0.03] p-1.5 shadow-[inset_0_1px_0_rgba(255,255,255,0.05)]">
                        @foreach ($planTypes as $typeKey => $typeLabel)
                            <button
                                type="button"
                                x-on:click="type = {{ $typeKey }}"
                                :class="type === {{ $typeKey }} ? 'bg-emerald-500 text-white shadow-[0_12px_24px_-18px_rgba(16,185,129,0.6)]' : 'text-white/58 hover:bg-white/[0.05] hover:text-white'"
                                class="rounded-full px-5 py-2.5 text-sm font-semibold transition"
                            >
                                {{ $typeLabel }}
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div class="mt-14">
            @foreach ($planTypes as $typeKey => $typeLabel)
                @php
                    $groupPlans = \Pricing::orderPlansForCards($pricing[$typeKey] ?? []);
                    $spotlightPlanId = \Pricing::resolveSpotlightPlanId($groupPlans);
                @endphp
                <div x-cloak x-show="type === {{ $typeKey }}" x-transition.opacity.duration.200ms style="display: none;">
                    <div class="guest-pricing-row mx-auto w-full max-w-[82.04rem]">
                        @foreach ($groupPlans as $plan)
                            @php
                                $isSpotlight = \Pricing::isSpotlightPlan($plan, $spotlightPlanId);
                            @endphp
                            <article
                                data-reveal
                                @class([
                                    'guest-pricing-card nova-tilt-hover relative flex h-full flex-col rounded-[1.75rem] border p-5 md:p-6',
                                    'guest-pricing-card--spotlight z-10 overflow-visible lg:h-[36rem] lg:-translate-y-2 lg:scale-[1.03]' => $isSpotlight,
                                    'overflow-hidden lg:h-[34rem] nova-card-surface border-white/8 bg-[linear-gradient(180deg,rgba(14,17,31,0.94)_0%,rgba(10,13,25,0.88)_100%)] shadow-[0_24px_60px_-42px_rgba(0,0,0,0.7)]' => ! $isSpotlight,
                                ])
                            >
                                @if ($isSpotlight)
                                    <div class="guest-pricing-card__frame" aria-hidden="true"></div>
                                    <span class="guest-pricing-card__badge absolute left-1/2 top-0 z-20 -translate-x-1/2 -translate-y-1/2">
                                        <i class="fa-solid fa-star text-[9px] opacity-90"></i>
                                        {{ __('Most popular') }}
                                    </span>
                                @endif

                                <div @class(['relative z-10 flex min-h-0 flex-1 flex-col overflow-hidden', 'pt-1' => $isSpotlight])>
                                    <div class="flex shrink-0 items-start justify-between gap-4">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span @class([
                                                'inline-flex items-center rounded-full px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.18em]',
                                                'bg-violet-400/12 text-violet-100' => $isSpotlight,
                                                'bg-white/[0.05] text-white/72' => ! $isSpotlight,
                                            ])>
                                                {{ \Pricing::cardDisplayName($plan['name']) }}
                                            </span>
                                            @if (!($plan['free_plan'] ?? false) && (int) ($plan['trial_day'] ?? 0) > 0)
                                                <x-ui.badge variant="warning">{{ __(':days-day trial', ['days' => (int) $plan['trial_day']]) }}</x-ui.badge>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="mt-5 shrink-0">
                                        <p class="text-4xl font-semibold tracking-[-0.08em] text-white md:text-5xl">
                                            {{ $plan['free_plan'] ? ($plan['currency_symbol'] ?: '$').'0' : ($plan['currency_symbol'] ?: '$').rtrim(rtrim(number_format((float) $plan['price'], 2), '0'), '.') }}
                                            <span class="text-lg font-semibold tracking-normal text-white/42">/{{ strtolower($typeLabel) }}</span>
                                        </p>
                                        <p class="mt-1.5 text-[10px] font-semibold uppercase tracking-[0.18em] text-white/38">{{ $plan['currency'] }} · {{ $plan['currency_name'] }}</p>
                                        <p class="mt-2 text-xs font-medium text-white/46">
                                            {{ match((int) $plan['type']){2 => __('Billed yearly'),3 => __('Pay once, use forever'),default => __('Billed monthly')} }}
                                        </p>
                                    </div>

                                    <p class="mt-4 line-clamp-2 min-h-[3.5rem] shrink-0 text-sm leading-7 text-white/56">{{ $plan['desc'] ?: __('A practical StackPosts plan for scheduling, automation, workspace control, and content operations.') }}</p>

                                    <div class="mt-5 shrink-0">
                                        @php
                                            $planTarget = $plan['model']->slug ?? $plan['id'];
                                        @endphp
                                        <a href="{{ $plan['free_plan'] ? (auth()->check() ? route('portal.dashboard') : ($signupEnabled ? route('register') : route('login'))) : route('payment.index', $planTarget) }}" @class([
                                            'inline-flex w-full items-center justify-center rounded-[0.9rem] px-5 py-3 text-sm font-semibold transition',
                                            'border border-emerald-400/24 bg-transparent text-emerald-100 hover:bg-emerald-400/8' => $plan['free_plan'],
                                            'bg-gradient-to-r from-violet-500 via-indigo-500 to-cyan-500 text-white shadow-[0_16px_36px_-20px_rgba(99,102,241,0.85)] hover:from-violet-400 hover:via-indigo-400 hover:to-cyan-400' => ! $plan['free_plan'] && $isSpotlight,
                                            'bg-emerald-500 text-white hover:bg-emerald-400' => ! $plan['free_plan'] && ! $isSpotlight,
                                        ])>
                                            {{ $plan['free_plan'] ? __('Start for Free') : __('Choose Plan') }}
                                        </a>
                                    </div>

                                    @include(theme_view('partials.pricing-included-heading', 'guest'))

                                    @include(theme_view('partials.pricing-feature-list', 'guest'), ['features' => $plan['features'] ?? []])
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <section class="guest-marketing-shell mx-auto px-6 pb-10 pt-4 lg:px-12">
        <p class="text-center text-sm font-medium text-white/40">{{ __('Trusted by secure payment services') }}</p>
        <div class="mt-6 flex flex-wrap justify-center gap-4">
            @foreach ([
                ['name' => 'Stripe', 'icon' => 'fa-brands fa-stripe'],
                ['name' => 'PayPal', 'icon' => 'fa-brands fa-paypal'],
                ['name' => 'Visa', 'icon' => 'fa-brands fa-cc-visa'],
                ['name' => 'Mastercard', 'icon' => 'fa-brands fa-cc-mastercard'],
                ['name' => 'Apple Pay', 'icon' => 'fa-brands fa-cc-apple-pay'],
            ] as $brand)
                <div class="nova-soft-surface inline-flex items-center gap-3 rounded-[1.15rem] border border-white/8 bg-white/[0.03] px-4 py-3 text-white/72">
                    <i class="{{ $brand['icon'] }} text-xl"></i>
                    <span class="text-sm font-semibold">{{ $brand['name'] }}</span>
                </div>
            @endforeach
        </div>
    </section>

    <section class="guest-marketing-shell guest-section-space mx-auto px-6 pt-0 lg:px-12">
        <div class="grid gap-4 lg:grid-cols-3">
            @foreach ($featuredFaqs->take(3) as $faq)
                <div class="nova-card-surface rounded-[1.8rem] border border-white/8 bg-[linear-gradient(180deg,rgba(14,17,31,0.92)_0%,rgba(10,13,25,0.82)_100%)] p-6">
                    <p class="text-sm font-semibold text-white">{{ $faq->titleForLocale() }}</p>
                    <p class="mt-3 text-sm leading-7 text-white/58">{{ $faq->contentPreview(150) }}</p>
                </div>
            @endforeach
        </div>
    </section>
@endcomponent
