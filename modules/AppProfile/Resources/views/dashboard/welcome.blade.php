@php
    $creditRemainingLabel = $credits['unlimited']
        ? __('Unlimited')
        : number_format((int) ($credits['remaining'] ?? 0));
    $usagePercent = min(100, max(0, (int) ($credits['usage_percent'] ?? 0)));
    $displayName = $user?->name ?: $user?->username ?: __('there');
    $billingAccount = $billingUser ?? $user;
    $accessLabel = $billingAccount?->isInPlanTrial() ? __('Trial') : __('Live');
    $accessDetail = $billingAccount?->isInPlanTrial()
        ? __('Trial ends :date', ['date' => $billingAccount?->trialEndsAt()?->format('M j, Y') ?: __('soon')])
        : $planExpiryLabel;
@endphp

<div
    data-portal-tour="dashboard-welcome"
    class="min-w-0 max-w-full overflow-hidden rounded-2xl border"
    style="border-color: rgba(var(--theme-border-color-rgb), 0.72); background-color: var(--theme-surface-overlay); box-shadow: 0 1px 0 rgba(var(--theme-border-color-rgb), 0.04), 0 24px 48px -40px rgba(15, 23, 42, 0.18);"
>
    <div class="grid min-w-0 xl:grid-cols-[minmax(0,1fr)_min(100%,22rem)] xl:divide-x" style="divide-color: rgba(var(--theme-border-color-rgb), 0.55);">
        {{-- Primary workspace narrative --}}
        <section class="min-w-0 px-5 py-6 sm:px-7 sm:py-8">
            <div class="flex flex-wrap items-center gap-2">
                <span
                    class="inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-[11px] font-medium tabular-nums"
                    style="color: var(--theme-muted-text-color); background-color: color-mix(in srgb, var(--theme-surface-base) 92%, transparent);"
                >
                    <i class="fa-regular fa-calendar text-[10px] opacity-70"></i>
                    {{ $todayLabel }}
                </span>
                <span
                    class="inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-[11px] font-semibold"
                    style="color: var(--theme-success-color); background-color: rgba(var(--theme-success-color-rgb), 0.1);"
                >
                    <span class="h-1.5 w-1.5 rounded-full" style="background-color: currentColor;"></span>
                    {{ __('Portal ready') }}
                </span>
                <span class="hidden h-4 w-px sm:inline-block" style="background-color: rgba(var(--theme-border-color-rgb), 0.65);"></span>
                <span class="hidden text-xs sm:inline" style="color: var(--theme-muted-text-color);">
                    <span class="font-medium" style="color: var(--theme-header-text-color);">{{ $planName }}</span>
                    <span class="mx-1 opacity-50">·</span>
                    {{ $accessDetail }}
                </span>
            </div>

            <h1 class="mt-5 text-[1.75rem] font-semibold leading-tight tracking-[-0.04em] sm:text-[2.125rem]" style="color: var(--theme-header-text-color);">
                {{ __('Welcome back, :name', ['name' => $displayName]) }}
            </h1>
            <p class="mt-2 max-w-xl text-sm leading-6 sm:text-[15px]" style="color: var(--theme-muted-text-color);">
                {{ __('Plan, credits, and account health at a glance—then jump into publishing, teams, or automation.') }}
            </p>

            <dl class="mt-8 grid gap-3 sm:grid-cols-3">
                <div
                    class="rounded-xl border px-4 py-3.5"
                    style="border-color: rgba(var(--theme-border-color-rgb), 0.55); background-color: color-mix(in srgb, var(--theme-surface-base) 94%, transparent);"
                >
                    <dt class="text-[11px] font-semibold uppercase tracking-[0.14em]" style="color: var(--theme-muted-text-color);">{{ __('Plan') }}</dt>
                    <dd class="mt-1.5 text-base font-semibold tracking-[-0.02em]" style="color: var(--theme-header-text-color);">{{ $planName }}</dd>
                    <dd class="mt-0.5 text-xs leading-5" style="color: var(--theme-muted-text-color);">{{ __('Active on this workspace') }}</dd>
                </div>

                <div
                    class="rounded-xl border px-4 py-3.5"
                    style="border-color: rgba(var(--theme-border-color-rgb), 0.55); background-color: color-mix(in srgb, var(--theme-surface-base) 94%, transparent);"
                >
                    <dt class="text-[11px] font-semibold uppercase tracking-[0.14em]" style="color: var(--theme-muted-text-color);">{{ __('Access') }}</dt>
                    <dd class="mt-1.5 flex items-center gap-2">
                        <span class="text-base font-semibold tracking-[-0.02em]" style="color: var(--theme-header-text-color);">{{ $accessLabel }}</span>
                        @if ($accessLabel === __('Live'))
                            <span class="rounded px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide" style="background-color: rgba(var(--theme-success-color-rgb), 0.12); color: var(--theme-success-color);">{{ __('OK') }}</span>
                        @endif
                    </dd>
                    <dd class="mt-0.5 text-xs leading-5" style="color: var(--theme-muted-text-color);">{{ $accessDetail }}</dd>
                </div>

                <div
                    class="rounded-xl border px-4 py-3.5"
                    style="border-color: rgba(var(--theme-border-color-rgb), 0.55); background-color: color-mix(in srgb, var(--theme-surface-base) 94%, transparent);"
                >
                    <dt class="text-[11px] font-semibold uppercase tracking-[0.14em]" style="color: var(--theme-muted-text-color);">{{ __('Workspace') }}</dt>
                    <dd class="mt-1.5 text-base font-semibold tracking-[-0.02em]" style="color: var(--theme-success-color);">{{ __('Operational') }}</dd>
                    <dd class="mt-0.5 text-xs leading-5" style="color: var(--theme-muted-text-color);">
                        {{ ! empty($usesWorkspaceBilling) ? __('Usage billed to workspace owner') : __('Billing and limits are in sync') }}
                    </dd>
                </div>
            </dl>
        </section>

        {{-- Credits wallet --}}
        <aside
            class="min-w-0 px-5 py-6 sm:px-6 sm:py-7 xl:px-6"
            style="background: linear-gradient(180deg, color-mix(in srgb, var(--theme-surface-base) 98%, rgba(var(--theme-accent-rgb), 0.03)) 0%, color-mix(in srgb, var(--theme-surface-overlay) 96%, transparent) 100%);"
        >
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.14em]" style="color: var(--theme-muted-text-color);">{{ __('Credits') }}</p>
                    <p class="mt-2 text-[2rem] font-semibold leading-none tracking-[-0.05em] sm:text-[2.25rem]" style="color: var(--theme-header-text-color);">
                        {{ $creditRemainingLabel }}
                    </p>
                </div>
                @if ($credits['unlimited'])
                    <span
                        class="shrink-0 rounded-md px-2 py-1 text-[10px] font-bold uppercase tracking-[0.12em]"
                        style="color: var(--theme-accent); background-color: rgba(var(--theme-accent-rgb), 0.1);"
                    >
                        {{ __('No cap') }}
                    </span>
                @endif
            </div>

            <p class="mt-3 text-sm leading-6" style="color: var(--theme-muted-text-color);">
                {{ $credits['unlimited']
                    ? __('Generate across AI writing, media, and automation without hitting a hard ceiling.')
                    : __('Balance for image generation, AI writing, and automation runs.') }}
            </p>

            <div class="mt-5 grid grid-cols-2 gap-2.5">
                <div
                    class="rounded-lg border px-3 py-3"
                    style="border-color: rgba(var(--theme-border-color-rgb), 0.5); background-color: color-mix(in srgb, var(--theme-surface-overlay) 88%, transparent);"
                >
                    <p class="text-[10px] font-semibold uppercase tracking-[0.12em]" style="color: var(--theme-muted-text-color);">{{ __('Used') }}</p>
                    <p class="mt-1 text-xl font-semibold tabular-nums tracking-tight" style="color: var(--theme-header-text-color);">{{ number_format((int) $credits['used']) }}</p>
                </div>
                <div
                    class="rounded-lg border px-3 py-3"
                    style="border-color: rgba(var(--theme-success-color-rgb), 0.22); background-color: rgba(var(--theme-success-color-rgb), 0.06);"
                >
                    <p class="text-[10px] font-semibold uppercase tracking-[0.12em]" style="color: var(--theme-muted-text-color);">{{ __('Available') }}</p>
                    <p class="mt-1 text-xl font-semibold tabular-nums tracking-tight" style="color: var(--theme-success-color);">{{ $creditRemainingLabel }}</p>
                </div>
            </div>

            <div
                class="mt-4 rounded-lg border px-3.5 py-3"
                style="border-color: rgba(var(--theme-border-color-rgb), 0.48); background-color: color-mix(in srgb, var(--theme-surface-overlay) 90%, transparent);"
            >
                @if ($credits['unlimited'])
                    <div class="flex items-center justify-between gap-3 text-xs" style="color: var(--theme-muted-text-color);">
                        <span>{{ __('Lifetime usage') }}</span>
                        <span class="font-semibold tabular-nums" style="color: var(--theme-header-text-color);">{{ number_format((int) $credits['used']) }}</span>
                    </div>
                    <p class="mt-2 text-[11px] leading-5" style="color: var(--theme-muted-text-color);">
                        {{ __('Usage is tracked for reporting; your plan does not enforce a spending cap.') }}
                    </p>
                    @if (! empty($usageBreakdown))
                        <ul class="mt-3 space-y-1.5 border-t pt-3 text-[11px]" style="border-color: rgba(var(--theme-border-color-rgb), 0.45); color: var(--theme-muted-text-color);">
                            @foreach ($usageBreakdown as $row)
                                <li class="flex items-center justify-between gap-2">
                                    <span class="truncate">{{ $row['label'] }}</span>
                                    <span class="shrink-0 font-semibold tabular-nums" style="color: var(--theme-header-text-color);">{{ number_format((int) $row['total']) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                @else
                    <div class="flex items-end justify-between gap-3">
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-[0.12em]" style="color: var(--theme-muted-text-color);">{{ __('Consumption') }}</p>
                            <p class="mt-1 text-lg font-semibold tabular-nums" style="color: var(--theme-header-text-color);">{{ $usagePercent }}%</p>
                        </div>
                        <p class="text-right text-[11px] leading-5" style="color: var(--theme-muted-text-color);">
                            {{ __(':left remaining', ['left' => $creditRemainingLabel]) }}
                        </p>
                    </div>
                    <div class="mt-3 h-2 overflow-hidden rounded-full" style="background-color: rgba(var(--theme-border-color-rgb), 0.35);">
                        <div
                            class="h-full rounded-full transition-[width] duration-500"
                            style="width: {{ $usagePercent }}%; background: linear-gradient(90deg, rgba(var(--theme-accent-rgb), 0.85), rgba(var(--theme-accent-rgb), 0.55));"
                        ></div>
                    </div>
                @endif
            </div>

            @if (! empty($canViewPortalCredits) && ! empty($portalCreditsUrl))
                <a
                    href="{{ $portalCreditsUrl }}"
                    wire:navigate
                    class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold transition-opacity hover:opacity-80"
                    style="color: var(--theme-accent);"
                >
                    <i class="fa-solid fa-chart-line text-[13px] opacity-80"></i>
                    {{ __('View credit activity') }}
                    <i class="fa-solid fa-arrow-right text-[10px] opacity-70"></i>
                </a>
            @endif
        </aside>
    </div>
</div>