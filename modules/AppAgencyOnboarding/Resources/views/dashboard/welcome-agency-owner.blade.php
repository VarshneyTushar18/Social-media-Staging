@php
    $creditRemainingLabel = $credits['unlimited']
        ? __('Unlimited')
        : number_format((int) ($credits['remaining'] ?? 0));
    $usagePercent = (int) ($credits['usage_percent'] ?? 0);
    $displayName = $user?->name ?: $user?->username ?: __('there');
    $expiryShort = $user?->plan_expires_at
        ? $user->plan_expires_at->format('Y-m-d')
        : __('No expiry');
    $liveLabel = $user?->isInPlanTrial() ? __('Trial') : __('Live');
    $projectCount = (int) ($workspaceCounts['projects'] ?? count($projects ?? []));
    $statCardClass = 'rounded-[1.05rem] border px-4 py-4';
    $statCardStyle = 'border-color: rgba(var(--theme-border-color-rgb),0.48); background: color-mix(in srgb, var(--theme-surface-overlay) 90%, transparent);';
@endphp

<div class="min-w-0 max-w-full">
    <div class="grid min-w-0 gap-5 xl:grid-cols-[minmax(0,1.65fr)_minmax(0,0.95fr)]">
        <section class="overflow-hidden rounded-[1.55rem] border p-4 sm:p-5 xl:p-6" style="border-color: rgba(var(--theme-border-color-rgb),0.55); background: var(--theme-card-background); box-shadow: 0 22px 50px -44px rgba(15,23,42,0.16);">
            <span class="inline-flex items-center gap-2 rounded-full px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.12em]" style="background: rgba(var(--theme-success-color-rgb),0.1); color: var(--theme-success-color);">
                <span class="h-2 w-2 rounded-full" style="background: currentColor;"></span>
                {{ __('Portal ready') }}
            </span>

            <h1 class="mt-4 text-[1.75rem] font-semibold tracking-[-0.04em] sm:text-[2rem]" style="color: var(--theme-header-text-color);">
                {{ __('Welcome, :name', ['name' => $displayName]) }}
            </h1>
            <p class="mt-2 max-w-xl text-sm leading-6" style="color: var(--theme-muted-text-color);">
                {{ __('Check your plan, team and work before you start.') }}
            </p>

            <div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
                <div class="{{ $statCardClass }}" style="{{ $statCardStyle }}">
                    <p class="text-xl font-semibold tracking-[-0.03em]" style="color: var(--theme-header-text-color);">{{ $planName }}</p>
                    <p class="mt-2 text-xs" style="color: var(--theme-muted-text-color);">{{ __('Current plan') }}</p>
                </div>
                <div class="{{ $statCardClass }}" style="border-color: rgba(var(--theme-success-color-rgb),0.16); background: color-mix(in srgb, var(--theme-surface-overlay) 90%, rgba(var(--theme-success-color-rgb),0.04));">
                    <p class="text-xl font-semibold tracking-[-0.03em]" style="color: var(--theme-success-color);">{{ $liveLabel }}</p>
                    <p class="mt-2 text-xs" style="color: var(--theme-muted-text-color);">{{ __('Expires :date', ['date' => $expiryShort]) }}</p>
                </div>
                <div class="{{ $statCardClass }}" style="{{ $statCardStyle }}">
                    <p class="text-2xl font-semibold tracking-[-0.04em]" style="color: var(--theme-header-text-color);">{{ number_format((int) ($workspaceCounts['teams'] ?? 0)) }}</p>
                    <p class="mt-2 text-xs" style="color: var(--theme-muted-text-color);">{{ __('Teams') }}</p>
                </div>
                <div class="{{ $statCardClass }}" style="{{ $statCardStyle }}">
                    <p class="text-2xl font-semibold tracking-[-0.04em]" style="color: var(--theme-header-text-color);">{{ number_format((int) ($workspaceCounts['members'] ?? 0)) }}</p>
                    <p class="mt-2 text-xs" style="color: var(--theme-muted-text-color);">{{ __('Members') }}</p>
                </div>
                <div class="{{ $statCardClass }}" style="{{ $statCardStyle }}">
                    <p class="text-2xl font-semibold tracking-[-0.04em]" style="color: var(--theme-header-text-color);">{{ number_format($projectCount) }}</p>
                    <p class="mt-2 text-xs" style="color: var(--theme-muted-text-color);">{{ __('Projects') }}</p>
                </div>
            </div>

        </section>

        <section class="overflow-hidden rounded-[1.55rem] border p-4 sm:p-5" style="border-color: rgba(var(--theme-border-color-rgb),0.55); background: var(--theme-card-background); box-shadow: 0 22px 50px -44px rgba(15,23,42,0.14);">
            <div class="flex items-start justify-between gap-3">
                <p class="text-[11px] font-semibold uppercase tracking-[0.22em]" style="color: var(--theme-muted-text-color);">{{ __('Your credits') }}</p>
                @if ($credits['unlimited'])
                    <span class="rounded-full px-2.5 py-1 text-[10px] font-semibold uppercase tracking-[0.14em]" style="background: rgba(var(--theme-warning-color-rgb),0.12); color: var(--theme-warning-color);">{{ __('Unlimited') }}</span>
                @endif
            </div>
            <p class="mt-3 text-[2rem] font-semibold leading-none tracking-[-0.05em]" style="color: var(--theme-header-text-color);">{{ $creditRemainingLabel }}</p>
            <p class="mt-3 text-sm leading-6" style="color: var(--theme-muted-text-color);">
                {{ $credits['unlimited']
                    ? __(':used credits used so far. No limit on AI writing, media and automation.', ['used' => number_format((int) $credits['used'])])
                    : __(':used credits used so far.', ['used' => number_format((int) $credits['used'])]) }}
            </p>

            <div class="mt-4 h-2 overflow-hidden rounded-full" style="background: rgba(var(--theme-border-color-rgb),0.28);">
                <div class="h-full rounded-full" style="width: {{ max($credits['unlimited'] ? 10 : 4, $usagePercent) }}%; background: linear-gradient(90deg, rgba(var(--theme-accent-rgb),0.85), rgba(var(--theme-accent-rgb),0.55));"></div>
            </div>

            @if (! empty($canViewPortalCredits) && ! empty($portalCreditsUrl))
                <x-ui.button :href="$portalCreditsUrl" variant="outline" size="sm" class="mt-5 w-full justify-center" wire:navigate>
                    {{ __('See credit usage') }}
                </x-ui.button>
            @endif
        </section>
    </div>
</div>