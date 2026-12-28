@component(theme_view('layouts.app', 'app'), ['title' => __('Packages')])
    <div class="space-y-6">
        @php
            $featuredPercent = $summary['total'] > 0 ? (int) round(($summary['featured'] / $summary['total']) * 100) : 0;
            $startingAtLabel = $summary['startingAt'] !== null
                ? (($user?->plan?->currency_symbol ?: '$').number_format((float) $summary['startingAt'], 2))
                : __('N/A');
        @endphp

        <section class="overflow-hidden rounded-[1.75rem] border" style="border-color: rgba(var(--theme-border-color-rgb), 0.68); background:
            radial-gradient(circle at 0% 0%, rgba(var(--theme-accent-rgb), 0.20), transparent 34%),
            radial-gradient(circle at 86% 18%, rgba(var(--theme-success-color-rgb), 0.12), transparent 32%),
            linear-gradient(135deg, rgba(var(--theme-surface-base-rgb,255,255,255),0.98), rgba(var(--theme-surface-base-rgb,255,255,255),0.94));
        ">
            <div class="grid gap-6 px-5 py-6 sm:px-8 lg:grid-cols-[minmax(0,1fr)_minmax(300px,0.38fr)] lg:items-center">
                <div class="flex min-w-0 gap-4">
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-[1rem]" style="background-color: rgba(var(--theme-accent-rgb), 0.14); color: var(--theme-accent);">
                        <i class="fa-solid fa-box-open text-xl"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.24em]" style="color: var(--theme-accent);">{{ __('User portal') }}</p>
                        <h1 class="mt-2 text-[1.8rem] font-semibold tracking-[-0.05em] sm:text-[2.15rem]" style="color: var(--theme-header-text-color);">{{ __('Packages') }}</h1>
                        <p class="mt-3 max-w-3xl text-sm leading-7" style="color: var(--theme-muted-text-color);">{{ __('Compare plan limits, included features, and checkout options before changing your subscription.') }}</p>
                    </div>
                </div>

                <div class="rounded-[1.2rem] border p-4 shadow-sm" style="border-color: rgba(var(--theme-border-color-rgb), 0.64); background-color: rgba(var(--theme-surface-base-rgb,255,255,255),0.96);">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-[0.22em]" style="color: var(--theme-muted-text-color);">{{ __('Current workspace') }}</p>
                            <p class="mt-2 text-base font-semibold" style="color: var(--theme-header-text-color);">{{ $user?->plan?->name ?: __('No active plan') }}</p>
                            <p class="mt-1 text-sm" style="color: var(--theme-muted-text-color);">{{ __('Review invoices and active billing from one place.') }}</p>
                        </div>
                        <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full" style="background-color: rgba(var(--theme-success-color-rgb), 0.12); color: var(--theme-success-color);">
                            <i class="fa-solid fa-receipt"></i>
                        </span>
                    </div>
                    <x-ui.button href="{{ route('portal.billing') }}" variant="outline" class="mt-4 w-full justify-center" wire:navigate>
                        <i class="fa-solid fa-file-invoice-dollar me-2"></i>{{ __('Open billing') }}
                    </x-ui.button>
                </div>
            </div>
        </section>

        <div class="grid gap-5 md:grid-cols-3">
            <x-ui.card class="p-5">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.2em]" style="color: var(--theme-accent);">{{ __('Plans') }}</p>
                        <p class="mt-4 text-3xl font-semibold tracking-[-0.05em]" style="color: var(--theme-header-text-color);">{{ number_format($summary['total']) }}</p>
                    </div>
                    <span class="inline-flex h-11 w-11 items-center justify-center rounded-[0.9rem]" style="background-color: rgba(var(--theme-accent-rgb), 0.12); color: var(--theme-accent);">
                        <i class="fa-solid fa-table-list"></i>
                    </span>
                </div>
                <p class="mt-4 text-sm leading-6" style="color: var(--theme-muted-text-color);">{{ __('Packages currently available in the subscription catalog.') }}</p>
                <div class="mt-5 h-2 overflow-hidden rounded-full bg-slate-200/70 dark:bg-slate-800">
                    <div class="h-full rounded-full" style="width: 100%; background-color: var(--theme-accent);"></div>
                </div>
            </x-ui.card>

            <x-ui.card class="p-5">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.2em]" style="color: var(--theme-success-color);">{{ __('Featured') }}</p>
                        <p class="mt-4 text-3xl font-semibold tracking-[-0.05em]" style="color: var(--theme-header-text-color);">{{ number_format($summary['featured']) }}</p>
                    </div>
                    <span class="inline-flex h-11 w-11 items-center justify-center rounded-[0.9rem]" style="background-color: rgba(var(--theme-success-color-rgb), 0.12); color: var(--theme-success-color);">
                        <i class="fa-solid fa-star"></i>
                    </span>
                </div>
                <p class="mt-4 text-sm leading-6" style="color: var(--theme-muted-text-color);">{{ __('Plans highlighted as the recommended upgrade path.') }}</p>
                <div class="mt-5 flex items-center gap-3">
                    <div class="h-2 flex-1 overflow-hidden rounded-full bg-slate-200/70 dark:bg-slate-800">
                        <div class="h-full rounded-full" style="width: {{ $featuredPercent }}%; background-color: var(--theme-success-color);"></div>
                    </div>
                    <span class="text-xs font-semibold" style="color: var(--theme-muted-text-color);">{{ $featuredPercent }}%</span>
                </div>
            </x-ui.card>

            <x-ui.card class="p-5">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.2em]" style="color: var(--theme-warning-color);">{{ __('Starting at') }}</p>
                        <p class="mt-4 text-3xl font-semibold tracking-[-0.05em]" style="color: var(--theme-header-text-color);">{{ $startingAtLabel }}</p>
                    </div>
                    <span class="inline-flex h-11 w-11 items-center justify-center rounded-[0.9rem]" style="background-color: rgba(var(--theme-warning-color-rgb), 0.12); color: var(--theme-warning-color);">
                        <i class="fa-solid fa-tags"></i>
                    </span>
                </div>
                <p class="mt-4 text-sm leading-6" style="color: var(--theme-muted-text-color);">{{ __('Lowest paid package price currently available.') }}</p>
                <div class="mt-5 h-2 overflow-hidden rounded-full bg-slate-200/70 dark:bg-slate-800">
                    <div class="h-full rounded-full" style="width: 100%; background-color: var(--theme-warning-color);"></div>
                </div>
            </x-ui.card>
        </div>

        @include(theme_view('partials.pricing-catalog-scope', 'guest'), [
            'pricing' => $pricing,
            'planTypes' => $planTypes,
            'defaultType' => $defaultType,
            'actionsView' => 'apppayments::partials.pricing-plan-card-actions-packages',
            'actionContext' => ['user' => $user],
        ])
    </div>
@endcomponent
