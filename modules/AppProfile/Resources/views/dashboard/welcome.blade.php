@php
    $creditRemainingLabel = $credits['unlimited']
        ? __('Unlimited')
        : number_format((int) ($credits['remaining'] ?? 0));
    $displayName = $user?->name ?: $user?->username ?: __('there');
    $canRequestMoreCredits = ($canRequestMoreCredits ?? false) && filled($creditRequestUrl ?? null);
    $dateLine = ($dateBadge ?? now()->translatedFormat('j F Y')).' | '.($roleLabel ?? __('Team member'));
@endphp

<div class="workspace-member-welcome min-w-0 max-w-full" data-portal-tour="dashboard-welcome">
    <style>
        .workspace-member-panel {
            overflow: hidden;
            border-radius: 1.55rem;
            border: 1px solid rgba(var(--theme-border-color-rgb), 0.55);
            background: var(--theme-card-background);
            box-shadow: 0 22px 50px -44px rgba(15, 23, 42, 0.16);
            padding: 1.35rem 1.4rem;
        }

        @media (min-width: 640px) {
            .workspace-member-panel {
                padding: 1.5rem 1.65rem;
            }
        }

        .workspace-member-panel__grid {
            display: grid;
            gap: 1.5rem;
            align-items: start;
        }

        @media (min-width: 1024px) {
            .workspace-member-panel__grid {
                grid-template-columns: minmax(0, 1fr) minmax(19rem, 21.5rem);
                gap: 2rem;
            }
        }

        .workspace-member-panel__meta {
            margin: 0;
            font-size: 0.6875rem;
            font-weight: 600;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            color: var(--theme-muted-text-color);
        }

        .workspace-member-panel__title {
            margin: 1rem 0 0;
            font-size: clamp(1.65rem, 2.4vw, 2rem);
            font-weight: 600;
            letter-spacing: -0.04em;
            line-height: 1.15;
            color: var(--theme-header-text-color);
        }

        .workspace-member-panel__subtitle {
            margin: 0.5rem 0 0;
            font-size: 0.875rem;
            line-height: 1.6;
            color: var(--theme-muted-text-color);
        }

        .workspace-member-panel__stats {
            display: grid;
            gap: 0.75rem;
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .workspace-member-stat {
            display: flex;
            min-height: 100%;
            flex-direction: column;
            border-radius: 1.15rem;
            border: 1px solid rgba(var(--theme-border-color-rgb), 0.48);
            background: color-mix(in srgb, var(--theme-surface-overlay) 90%, transparent);
            padding: 1rem 1.05rem;
        }

        @media (min-width: 640px) {
            .workspace-member-stat {
                padding: 1rem 1.15rem;
            }
        }

        .workspace-member-stat__label {
            margin: 0;
            font-size: 0.6875rem;
            font-weight: 600;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--theme-muted-text-color);
        }

        .workspace-member-stat__value {
            margin: 0.5rem 0 0;
            font-size: 1.85rem;
            font-weight: 600;
            line-height: 1;
            letter-spacing: -0.03em;
            color: var(--theme-success-color);
        }

        .workspace-member-stat__value--neutral {
            margin-top: 0.65rem;
            font-size: 1.125rem;
            line-height: 1.35;
            letter-spacing: -0.02em;
            color: var(--theme-header-text-color);
        }

        .workspace-member-stat__action {
            margin-top: auto;
            padding-top: 1rem;
        }

        .workspace-member-stat__action :is(button, a) {
            height: auto !important;
            min-height: 2.25rem;
            padding-top: 0.5rem !important;
            padding-bottom: 0.5rem !important;
            line-height: 1.35 !important;
            white-space: normal !important;
            text-align: center;
            font-size: 0.75rem !important;
        }
    </style>

    <section class="workspace-member-panel">
        <div class="workspace-member-panel__grid">
            <div class="min-w-0">
                <p class="workspace-member-panel__meta">{{ $dateLine }}</p>
                <h1 class="workspace-member-panel__title">{{ __('Welcome back, :name', ['name' => $displayName]) }}</h1>
                <p class="workspace-member-panel__subtitle">
                    {{ __('You\'re working in :workspace.', ['workspace' => $workspaceTeamName ?? __('Workspace')]) }}
                </p>
            </div>

            <div class="workspace-member-panel__stats">
                <div class="workspace-member-stat">
                    <p class="workspace-member-stat__label">{{ __('Available credits') }}</p>
                    <p class="workspace-member-stat__value" data-portal-member-credits-welcome-label>{{ $creditRemainingLabel }}</p>
                    @if ($canRequestMoreCredits)
                        <div class="workspace-member-stat__action">
                            <x-ui.button
                                type="button"
                                variant="primary"
                                size="sm"
                                block
                                class="w-full justify-center"
                                x-on:click="$dispatch('member-credit-request-open')"
                            >
                                {{ __('More credits') }}
                                <i class="fa-solid fa-coins text-[10px] opacity-90" aria-hidden="true"></i>
                            </x-ui.button>
                        </div>
                    @endif
                </div>
                <div class="workspace-member-stat">
                    <p class="workspace-member-stat__label">{{ __('Agency') }}</p>
                    <p class="workspace-member-stat__value workspace-member-stat__value--neutral">{{ $agencyName ?? __('Agency') }}</p>
                </div>
            </div>
        </div>
    </section>

    @once
        <script>
            document.addEventListener('livewire:init', () => {
                Livewire.on('member-portal-credits-synced', (payload) => {
                    const detail = Array.isArray(payload) ? (payload[0] ?? {}) : (payload ?? {});
                    const welcomeLabel = detail.remainingLabel ?? '';
                    const sidebarLabel = detail.sidebarCreditsLabel ?? welcomeLabel;

                    if (welcomeLabel !== '') {
                        document.querySelectorAll('[data-portal-member-credits-welcome-label]').forEach((element) => {
                            element.textContent = welcomeLabel;
                        });
                    }

                    if (sidebarLabel !== '') {
                        document.querySelectorAll('[data-portal-member-credits-sidebar-label]').forEach((element) => {
                            element.textContent = sidebarLabel;
                        });
                    }
                });
            });
        </script>
    @endonce
</div>