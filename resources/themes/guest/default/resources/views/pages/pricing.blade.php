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
                <div x-cloak x-show="type === {{ $typeKey }}" x-transition.opacity.duration.200ms style="display: none;">
                    @include(theme_view('partials.pricing-plans-row', 'guest'), [
                        'plans' => $pricing[$typeKey] ?? [],
                        'typeLabel' => $typeLabel,
                        'reveal' => true,
                        'actionContext' => ['signupEnabled' => $signupEnabled ?? true],
                        'planDescriptionFallback' => __('A practical StackPosts plan for scheduling, automation, workspace control, and content operations.'),
                    ])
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
