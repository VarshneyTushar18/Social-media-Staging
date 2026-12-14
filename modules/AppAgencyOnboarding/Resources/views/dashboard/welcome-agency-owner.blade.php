@php
    use Modules\AppAgencyOnboarding\Support\AgencyWorkspaceDashboard;

    $creditRemainingLabel = $credits['unlimited']
        ? __('Unlimited')
        : number_format((int) ($credits['remaining'] ?? 0));
    $usagePercent = (int) ($credits['usage_percent'] ?? 0);
    $inTrial = (bool) $user?->isInPlanTrial();
    $trialDaysLeft = $inTrial && $user?->plan_expires_at
        ? max(0, (int) today()->diffInDays($user->plan_expires_at->copy()->startOfDay()))
        : null;
    $planExpiryLabel = $user?->plan_expires_at
        ? $user->plan_expires_at->translatedFormat('j M Y')
        : __('No expiry');
    $projectCount = (int) ($workspaceCounts['projects'] ?? count($projects ?? []));
    $teamsUsed = (int) ($workspaceCounts['teams'] ?? 0);
    $membersInWorkspace = (int) ($workspaceCounts['members'] ?? 0);
    $planLimits = is_array($workspacePlanLimits ?? null) ? $workspacePlanLimits : [];
    $teamsLimit = (int) ($planLimits['teams'] ?? -1);
    $membersLimit = (int) ($planLimits['members_per_team'] ?? 5);
    $projectsLimit = (int) ($planLimits['projects'] ?? -1);
    $teamsUsageLabel = AgencyWorkspaceDashboard::formatUsageOfLimit($teamsUsed, $teamsLimit);
    $projectsUsageLabel = AgencyWorkspaceDashboard::formatUsageOfLimit($projectCount, $projectsLimit);
    $membersLimitLabel = AgencyWorkspaceDashboard::formatPlanLimit($membersLimit);
    $badgeClass = 'shrink-0 rounded-full border px-3 py-1 text-xs font-semibold';
    $badgeStyle = 'border-color: rgba(var(--theme-warning-color-rgb),0.35); background: rgba(var(--theme-warning-color-rgb),0.12); color: var(--theme-warning-color);';
    $innerCardClass = 'flex min-h-[8.5rem] flex-col rounded-[1.15rem] border px-4 py-4 sm:min-h-[9rem]';
    $innerCardStyle = 'border-color: rgba(var(--theme-border-color-rgb),0.42); background: color-mix(in srgb, var(--theme-surface-overlay) 88%, transparent);';
    $panelClass = 'flex flex-col overflow-hidden rounded-[1.55rem] border p-4 sm:p-5 xl:p-6';
    $panelStyle = 'border-color: rgba(var(--theme-border-color-rgb),0.55); background: var(--theme-card-background); box-shadow: 0 22px 50px -44px rgba(15,23,42,0.16);';
    $statLabelClass = 'text-[11px] font-semibold uppercase tracking-[0.14em]';
    $statValueClass = 'mt-3 text-lg font-semibold leading-snug tracking-[-0.03em] sm:text-xl';
    $statHintClass = 'mt-auto pt-2 text-xs leading-5';
    $barWidth = $credits['unlimited']
        ? max(4, min(12, $usagePercent > 0 ? $usagePercent : 6))
        : max(4, $usagePercent);
@endphp

<div class="min-w-0 max-w-full" data-portal-tour="dashboard-welcome">
    <div class="grid min-w-0 gap-5 xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <section class="{{ $panelClass }}" style="{{ $panelStyle }}">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <h2 class="text-base font-semibold tracking-[-0.02em] sm:text-lg" style="color: var(--theme-header-text-color);">{{ __('Your plan') }}</h2>
                    <p class="mt-1 text-sm leading-5" style="color: var(--theme-muted-text-color);">{{ __('What you can use right now.') }}</p>
                </div>
                @if ($inTrial && $trialDaysLeft !== null)
                    <span class="{{ $badgeClass }}" style="{{ $badgeStyle }}">
                        {{ trans_choice('Trial - :count day left|Trial - :count days left', $trialDaysLeft, ['count' => $trialDaysLeft]) }}
                    </span>
                @elseif (! $inTrial && $user?->hasActivePlan())
                    <span class="{{ $badgeClass }}" style="border-color: rgba(var(--theme-success-color-rgb),0.35); background: rgba(var(--theme-success-color-rgb),0.12); color: var(--theme-success-color);">
                        {{ __('Live') }}
                    </span>
                @endif
            </div>

            <div class="mt-5 grid min-w-0 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <div class="{{ $innerCardClass }}" style="{{ $innerCardStyle }}">
                    <p class="{{ $statLabelClass }}" style="color: var(--theme-muted-text-color);">{{ __('Current plan') }}</p>
                    <p class="{{ $statValueClass }}" style="color: var(--theme-header-text-color);">{{ $planName }}</p>
                    <p class="{{ $statHintClass }}" style="color: var(--theme-muted-text-color);">
                        @if ($inTrial)
                            {{ __('Trial ends :date', ['date' => $planExpiryLabel]) }}
                        @elseif ($user?->plan_expires_at)
                            {{ __('Expires :date', ['date' => $planExpiryLabel]) }}
                        @else
                            {{ __('Lifetime access on this plan') }}
                        @endif
                    </p>
                </div>

                <div class="{{ $innerCardClass }}" style="{{ $innerCardStyle }}">
                    <p class="{{ $statLabelClass }}" style="color: var(--theme-muted-text-color);">{{ __('Teams') }}</p>
                    <p class="{{ $statValueClass }}" style="color: var(--theme-header-text-color);">{{ $teamsUsageLabel }}</p>
                    <p class="{{ $statHintClass }}" style="color: var(--theme-muted-text-color);">{{ __('You can own') }}</p>
                </div>

                <div class="{{ $innerCardClass }}" style="{{ $innerCardStyle }}">
                    <p class="{{ $statLabelClass }}" style="color: var(--theme-muted-text-color);">{{ __('Members per team') }}</p>
                    <p class="{{ $statValueClass }}" style="color: var(--theme-header-text-color);">{{ $membersLimitLabel }}</p>
                    <p class="{{ $statHintClass }}" style="color: var(--theme-muted-text-color);">{{ __(':count in your workspace now', ['count' => number_format($membersInWorkspace)]) }}</p>
                </div>

                <div class="{{ $innerCardClass }}" style="{{ $innerCardStyle }}">
                    <p class="{{ $statLabelClass }}" style="color: var(--theme-muted-text-color);">{{ __('Projects') }}</p>
                    <p class="{{ $statValueClass }}" style="color: var(--theme-header-text-color);">{{ $projectsUsageLabel }}</p>
                    <p class="{{ $statHintClass }}" style="color: var(--theme-muted-text-color);">{{ __('On this plan') }}</p>
                </div>
            </div>
        </section>

        <section class="{{ $panelClass }} min-h-full" style="border-color: rgba(var(--theme-border-color-rgb),0.55); background: var(--theme-card-background); box-shadow: 0 22px 50px -44px rgba(15,23,42,0.14);">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <h2 class="text-base font-semibold tracking-[-0.02em] sm:text-lg" style="color: var(--theme-header-text-color);">{{ __('Your credits') }}</h2>
                    <p class="mt-1 text-sm leading-5" style="color: var(--theme-muted-text-color);">{{ __('For AI writing, media and automation.') }}</p>
                </div>
                @if ($credits['unlimited'])
                    <span class="{{ $badgeClass }}" style="{{ $badgeStyle }}">{{ __('Unlimited') }}</span>
                @endif
            </div>

            <p class="mt-5 text-[1.75rem] font-semibold leading-none tracking-[-0.04em] sm:text-[2rem]" style="color: var(--theme-header-text-color);">{{ $creditRemainingLabel }}</p>

            <div class="mt-4 h-1.5 overflow-hidden rounded-full" style="background: rgba(var(--theme-border-color-rgb),0.32);">
                <div class="h-full rounded-full" style="width: {{ $barWidth }}%; background: linear-gradient(90deg, rgba(var(--theme-accent-rgb),0.92), rgba(var(--theme-accent-rgb),0.5));"></div>
            </div>

            <p class="mt-3 text-sm leading-6" style="color: var(--theme-muted-text-color);">
                @if ($credits['unlimited'])
                    {{ __(':used credits used so far. There is no limit on your plan.', ['used' => number_format((int) $credits['used'])]) }}
                @else
                    {{ __(':used credits used so far.', ['used' => number_format((int) $credits['used'])]) }}
                @endif
            </p>

            @if (! empty($portalCreditsUrl))
                <a
                    href="{{ $portalCreditsUrl }}"
                    wire:navigate
                    class="mt-6 inline-flex w-full items-center justify-center rounded-[0.9rem] border px-4 py-3 text-sm font-semibold tracking-[-0.01em] transition hover:opacity-90"
                    style="border-color: rgba(var(--theme-border-color-rgb),0.62); color: var(--theme-header-text-color); background: color-mix(in srgb, var(--theme-surface-overlay) 35%, transparent);"
                >
                    {{ __('See credit usage') }}
                </a>
            @endif
        </section>
    </div>
</div>