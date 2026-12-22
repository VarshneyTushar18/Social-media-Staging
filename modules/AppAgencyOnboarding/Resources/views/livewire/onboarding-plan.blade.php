<div class="space-y-6">
    @include('appagencyonboarding::partials.stepper', [
        'steps' => $onboardingSteps ?? [],
        'current' => $currentStep,
    ])

    <section
        class="overflow-hidden rounded-[1.75rem] border"
        style="border-color: rgba(var(--theme-border-color-rgb), 0.68); background:
            radial-gradient(circle at 0% 0%, rgba(var(--theme-accent-rgb), 0.18), transparent 34%),
            radial-gradient(circle at 86% 18%, rgba(var(--theme-success-color-rgb), 0.10), transparent 32%),
            linear-gradient(135deg, rgba(var(--theme-surface-base-rgb,255,255,255),0.98), rgba(var(--theme-surface-base-rgb,255,255,255),0.94));
        "
    >
        <div class="px-5 py-6 sm:px-8">
            <p class="text-[11px] font-semibold uppercase tracking-[0.24em]" style="color: var(--theme-accent);">{{ __('Onboarding') }}</p>
            <h1 class="mt-2 text-[1.8rem] font-semibold tracking-[-0.05em] sm:text-[2rem]" style="color: var(--theme-header-text-color);">{{ __('Choose your plan') }}</h1>
            <p class="mt-3 max-w-3xl text-sm leading-7" style="color: var(--theme-muted-text-color);">
                @if ($isIndividualWorkspace ?? false)
                    {{ __('Choose a package for your freelance workspace. You will set up your brand and agents next — same steps as an agency.') }}
                @elseif (config('modules.appagencyonboarding.skip_payment_during_onboarding', true))
                    {{ __('Pick a package to continue setup. You can pay or upgrade later from billing.') }}
                @else
                    {{ __('Pick a Stackposts package for your agency. You can change or upgrade later from billing.') }}
                @endif
            </p>
        </div>
    </section>

    @error('plan')
        <x-ui.card class="border px-5 py-4" style="border-color: rgba(var(--theme-danger-color-rgb, 239, 68, 68), 0.35);">
            <p class="text-sm font-medium" style="color: var(--theme-danger-color);">{{ $message }}</p>
        </x-ui.card>
    @enderror

    @if (! $hasPlans)
        <x-ui.card class="px-6 py-4 text-center text-sm" style="color: var(--theme-warning-color);">
            {{ __('No active plans are configured yet. Ask an admin to enable plans in the admin area, then refresh this page.') }}
        </x-ui.card>
    @else
        <style>
            @include(theme_view('partials.pricing-cards-styles', 'guest'))
        </style>

        <div
            class="guest-pricing-scope overflow-hidden rounded-[1.75rem] border px-4 py-6 sm:px-6 lg:px-8"
            style="border-color: rgba(var(--theme-border-color-rgb), 0.68); background:
                radial-gradient(circle at 0% 0%, rgba(var(--theme-accent-rgb), 0.14), transparent 38%),
                radial-gradient(circle at 100% 0%, rgba(34, 211, 238, 0.08), transparent 34%),
                linear-gradient(180deg, rgba(8, 11, 22, 0.98) 0%, rgba(6, 8, 18, 0.96) 100%);
            "
        >
            <div x-data="{ type: {{ $defaultType }} }">
                @if ($planTypes->count() > 1)
                    <div class="mb-2 flex justify-center pb-4">
                        <div class="inline-flex items-center gap-1 rounded-full border border-white/10 bg-white/[0.03] p-1.5 shadow-[inset_0_1px_0_rgba(255,255,255,0.05)]">
                            @foreach ($planTypes as $typeKey => $typeLabel)
                                <button
                                    type="button"
                                    x-on:click="type = {{ $typeKey }}"
                                    x-bind:class="type === {{ $typeKey }} ? 'bg-emerald-500 text-white shadow-[0_12px_24px_-18px_rgba(16,185,129,0.6)]' : 'text-white/58 hover:bg-white/[0.05] hover:text-white'"
                                    class="rounded-full px-5 py-2.5 text-sm font-semibold transition"
                                >
                                    {{ $typeLabel }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                @foreach ($planTypes as $typeKey => $typeLabel)
                    <div x-cloak x-show="type === {{ $typeKey }}" x-transition.opacity.duration.200ms style="display: none;">
                        @include(theme_view('partials.pricing-plans-row', 'guest'), [
                            'plans' => $pricing[$typeKey] ?? [],
                            'typeLabel' => $typeLabel,
                            'actionsView' => 'appagencyonboarding::partials.pricing-plan-card-actions-onboarding',
                            'actionContext' => ['user' => $user],
                        ])
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @if ($planChosen ?? false)
        <div
            class="flex flex-col gap-4 rounded-[1.25rem] border px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6"
            style="border-color: rgba(var(--theme-border-color-rgb), 0.64); background-color: rgba(var(--theme-surface-base-rgb,255,255,255),0.96);"
        >
            <div>
                <p class="text-sm font-semibold" style="color: var(--theme-header-text-color);">
                    {{ __('Your plan') }}: {{ $currentPlanName }}
                </p>
                <p class="mt-1 text-sm" style="color: var(--theme-muted-text-color);">
                    {{ __('You can change your package below or continue to the next step.') }}
                </p>
            </div>
            <x-ui.button href="{{ route('portal.onboarding.project') }}" class="shrink-0">
                {{ __('Continue to project') }}
                <i class="fa-solid fa-arrow-right text-xs"></i>
            </x-ui.button>
        </div>
    @endif
</div>
