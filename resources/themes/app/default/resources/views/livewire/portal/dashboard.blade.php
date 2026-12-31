@php
    use Modules\AppAgencyOnboarding\Support\AgencyWorkspaceDashboard;

    $widthClasses = [
        'compact' => 'lg:col-span-4',
        'half' => 'lg:col-span-6',
        'wide' => 'lg:col-span-8',
        'full' => 'lg:col-span-12',
    ];

    $memberWorkspaceLayout = auth()->user() !== null
        && ! AgencyWorkspaceDashboard::usesOwnerLayout(auth()->user());
@endphp

<div
    class="workspace-dashboard min-w-0 max-w-full space-y-5 overflow-x-hidden lg:space-y-6"
    wire:key="portal-dashboard-root-{{ $dashboardRenderPass }}"
    @if ($portalWorkspacePollEnabled)
        wire:poll.15s.visible="syncPortalDashboard"
    @endif
    x-data
    x-init="
        const refreshPortalDashboard = () => {
            if (typeof $wire === 'undefined' || ! $wire) {
                return;
            }

            if (window.location.pathname.includes('portal/dashboard')) {
                $wire.$refresh();
            }
        };

        window.addEventListener('livewire:navigated', refreshPortalDashboard);
        window.addEventListener('pageshow', (event) => {
            if (event.persisted) {
                refreshPortalDashboard();
            }
        });
    "
>
    <style>
        .workspace-agency-table thead th,
        .workspace-agency-table [data-table-head] {
            font-size: 0.6875rem;
            font-weight: 600;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--theme-muted-text-color);
        }

        @media (pointer: coarse) {
            .workspace-dashboard button:not(.sr-only),
            .workspace-dashboard .workspace-owner-welcome a.inline-flex {
                min-height: 2.75rem;
            }

            .workspace-dashboard .workspace-member-welcome button:not(.sr-only) {
                min-height: unset;
            }
        }

        .workspace-member-main {
            display: grid;
            gap: 1.25rem;
            align-items: stretch;
        }

        @media (min-width: 1024px) {
            .workspace-member-main {
                grid-template-columns: minmax(0, 1.92fr) minmax(0, 1fr);
                gap: 1.25rem 1.35rem;
            }
        }
    </style>

    @if (($welcomeItems ?? []) !== [])
        <div class="min-w-0 max-w-full space-y-5 lg:space-y-6">
            @foreach ($welcomeItems as $item)
                <section wire:key="dashboard-welcome-{{ $item['id'] }}-{{ $dashboardRenderPass }}" class="min-w-0 max-w-full">
                    {!! $item['content'] !!}
                </section>
            @endforeach
        </div>
    @endif

    @if ($dashboardItems === [] && ($welcomeItems ?? []) === [])
        <x-ui.empty
            :title="__('No dashboard items registered')"
            :description="__('Start by registering widgets from user-facing modules with register_user_dashboard_item().')"
        />
    @elseif ($dashboardItems !== [])
        <div @class([
            'min-w-0 max-w-full',
            'workspace-member-main' => $memberWorkspaceLayout,
            'grid items-stretch gap-x-5 gap-y-5 lg:gap-y-6 lg:grid-cols-12' => ! $memberWorkspaceLayout,
        ])>
            @foreach ($dashboardItems as $item)
                <section
                    wire:key="dashboard-item-{{ $item['id'] }}-{{ $dashboardRenderPass }}"
                    @class([
                        'flex min-h-0 min-w-0 max-w-full flex-col',
                        $widthClasses[$item['width'] ?? 'half'] ?? $widthClasses['half'] => ! $memberWorkspaceLayout,
                    ])
                >
                    <div class="min-h-0 flex-1 [&>section]:h-full">
                        {!! $item['content'] !!}
                    </div>
                </section>
            @endforeach
        </div>
    @endif
</div>