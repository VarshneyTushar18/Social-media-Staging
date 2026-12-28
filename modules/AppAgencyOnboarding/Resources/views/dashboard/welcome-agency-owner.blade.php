@php
    use Illuminate\Support\Facades\Route;
    use Modules\AppAgencyOnboarding\Support\AgencyWorkspaceDashboard;
    use Modules\AppCredits\Support\CreditQuotaMeter;

    $creditMeter = $creditMeter ?? CreditQuotaMeter::fromSummary([
        'limit' => $credits['limit'] ?? null,
        'used' => $credits['used'] ?? 0,
        'remaining' => $credits['remaining'] ?? null,
        'unlimited' => $credits['unlimited'] ?? false,
    ]);
    $creditRemainingLabel = $credits['unlimited']
        ? __('Unlimited')
        : number_format((int) ($credits['remaining'] ?? 0));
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
    $creditsUrl = $portalCreditsUrl ?? (Route::has('portal.credits') ? route('portal.credits') : null);

    $badgeClass = 'shrink-0 rounded-full border px-3 py-1 text-xs font-semibold leading-tight';
    $badgeStyle = 'border-color: rgba(var(--theme-warning-color-rgb),0.38); background: rgba(var(--theme-warning-color-rgb),0.14); color: var(--theme-warning-color);';
@endphp

<div class="workspace-owner-welcome min-w-0 max-w-full" data-portal-tour="dashboard-welcome">
    <style>
        .workspace-owner-welcome {
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
        }

        @media (min-width: 1100px) {
            .workspace-owner-welcome {
                display: grid;
                grid-template-columns: minmax(0, 1.92fr) minmax(0, 1fr);
                align-items: stretch;
            }
        }

        .workspace-owner-panel {
            display: flex;
            flex-direction: column;
            overflow: hidden;
            border-radius: 1.55rem;
            border: 1px solid rgba(var(--theme-border-color-rgb), 0.55);
            background: var(--theme-card-background);
            box-shadow: 0 22px 50px -44px rgba(15, 23, 42, 0.16);
            padding: 1.25rem;
        }

        @media (min-width: 640px) {
            .workspace-owner-panel {
                padding: 1.35rem 1.5rem;
            }
        }

        @media (min-width: 1280px) {
            .workspace-owner-panel {
                padding: 1.5rem 1.65rem;
            }
        }

        .workspace-plan-panel {
            container-type: inline-size;
            container-name: workspace-plan;
        }

        .workspace-plan-stats {
            display: grid;
            gap: 0.75rem;
            grid-template-columns: minmax(0, 1fr);
            margin-top: 1.25rem;
        }

        @container workspace-plan (min-width: 36rem) {
            .workspace-plan-stats {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }

        @container workspace-plan (min-width: 22rem) and (max-width: 35.99rem) {
            .workspace-plan-stats {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        .workspace-plan-stat {
            display: flex;
            min-height: 8.5rem;
            flex-direction: column;
            border-radius: 1.15rem;
            border: 1px solid rgba(var(--theme-border-color-rgb), 0.42);
            background: color-mix(in srgb, var(--theme-surface-overlay) 88%, transparent);
            padding: 1rem 1rem 0.9rem;
        }

        @media (min-width: 640px) {
            .workspace-plan-stat {
                min-height: 9rem;
                padding: 1rem 1.1rem;
            }
        }

        .workspace-credits-panel {
            min-height: 100%;
        }

        .workspace-credits-panel .workspace-credits-body {
            flex: 1 1 auto;
        }

        .workspace-credits-cta {
            margin-top: auto;
            padding-top: 1.5rem;
        }
    </style>

    <section class="workspace-owner-panel workspace-plan-panel">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0 pr-2">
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

        <div class="workspace-plan-stats">
            <div class="workspace-plan-stat">
                <p class="text-[11px] font-semibold uppercase tracking-[0.14em]" style="color: var(--theme-muted-text-color);">{{ __('Current plan') }}</p>
                <p class="mt-3 text-lg font-semibold leading-snug tracking-[-0.03em] sm:text-xl" style="color: var(--theme-header-text-color);">{{ $planName }}</p>
                <p class="mt-auto pt-2 text-xs leading-5" style="color: var(--theme-muted-text-color);">
                    @if ($inTrial)
                        {{ __('Trial ends :date', ['date' => $planExpiryLabel]) }}
                    @elseif ($user?->plan_expires_at)
                        {{ __('Expires :date', ['date' => $planExpiryLabel]) }}
                    @else
                        {{ __('Lifetime access on this plan') }}
                    @endif
                </p>
            </div>

            <div class="workspace-plan-stat">
                <p class="text-[11px] font-semibold uppercase tracking-[0.14em]" style="color: var(--theme-muted-text-color);">{{ __('Teams') }}</p>
                <p class="mt-3 text-lg font-semibold leading-snug tracking-[-0.03em] sm:text-xl" style="color: var(--theme-header-text-color);">{{ $teamsUsageLabel }}</p>
                <p class="mt-auto pt-2 text-xs leading-5" style="color: var(--theme-muted-text-color);">{{ __('You can own') }}</p>
            </div>

            <div class="workspace-plan-stat">
                <p class="text-[11px] font-semibold uppercase tracking-[0.14em]" style="color: var(--theme-muted-text-color);">{{ __('Members per team') }}</p>
                <p class="mt-3 text-lg font-semibold leading-snug tracking-[-0.03em] sm:text-xl" style="color: var(--theme-header-text-color);">{{ $membersLimitLabel }}</p>
                <p class="mt-auto pt-2 text-xs leading-5" style="color: var(--theme-muted-text-color);">{{ __(':count in your workspace now', ['count' => number_format($membersInWorkspace)]) }}</p>
            </div>

            <div class="workspace-plan-stat">
                <p class="text-[11px] font-semibold uppercase tracking-[0.14em]" style="color: var(--theme-muted-text-color);">{{ __('Projects') }}</p>
                <p class="mt-3 text-lg font-semibold leading-snug tracking-[-0.03em] sm:text-xl" style="color: var(--theme-header-text-color);">{{ $projectsUsageLabel }}</p>
                <p class="mt-auto pt-2 text-xs leading-5" style="color: var(--theme-muted-text-color);">{{ __('On this plan') }}</p>
            </div>
        </div>
    </section>

    <section class="workspace-owner-panel workspace-credits-panel">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0 pr-2">
                <h2 class="text-base font-semibold tracking-[-0.02em] sm:text-lg" style="color: var(--theme-header-text-color);">{{ __('Your credits') }}</h2>
                <p class="mt-1 text-sm leading-5" style="color: var(--theme-muted-text-color);">{{ __('For AI writing, media and automation.') }}</p>
            </div>
            @if ($credits['unlimited'])
                <span class="{{ $badgeClass }}" style="{{ $badgeStyle }}">{{ __('Unlimited') }}</span>
            @endif
        </div>

        <div class="workspace-credits-body">
            <p class="mt-5 text-[1.75rem] font-semibold leading-none tracking-[-0.04em] sm:text-[2rem]" style="color: var(--theme-header-text-color);">{{ $creditRemainingLabel }}</p>

            @if ($credits['unlimited'])
                <div class="mt-4 h-1.5 overflow-hidden rounded-full" style="background: rgba(var(--theme-border-color-rgb),0.34);">
                    <div class="h-full rounded-full" style="width: 100%; background-color: {{ CreditQuotaMeter::COLOR_GREEN }};"></div>
                </div>
            @else
                @include('appcredits::partials.credit-quota-meter', [
                    'meter' => $creditMeter,
                    'class' => 'mt-4',
                ])
            @endif

            <p class="mt-3 text-sm leading-6" style="color: var(--theme-muted-text-color);">
                @if ($credits['unlimited'])
                    {{ __(':used credits used so far. There is no limit on your plan.', ['used' => number_format((int) $credits['used'])]) }}
                @else
                    {{ __(':used credits used so far.', ['used' => number_format((int) $credits['used'])]) }}
                @endif
            </p>
        </div>

        @if (! empty($creditsUrl))
            <div class="workspace-credits-cta">
                <a
                    href="{{ $creditsUrl }}"
                    wire:navigate
                    class="inline-flex w-full items-center justify-center rounded-[0.9rem] border px-4 py-3 text-sm font-semibold tracking-[-0.01em] transition hover:opacity-90"
                    style="border-color: rgba(var(--theme-border-color-rgb),0.62); color: var(--theme-header-text-color); background: color-mix(in srgb, var(--theme-surface-overlay) 35%, transparent);"
                >
                    {{ __('See credit usage') }}
                </a>
            </div>
        @endif
    </section>
</div>