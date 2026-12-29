@php
    $widthClasses = [
        'compact' => 'lg:col-span-4',
        'half' => 'lg:col-span-6',
        'wide' => 'lg:col-span-8',
        'full' => 'lg:col-span-12',
    ];
@endphp

<div class="workspace-dashboard min-w-0 max-w-full space-y-5 overflow-x-hidden lg:space-y-6">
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
        }
    </style>

    @if (($welcomeItems ?? []) !== [])
        <div class="min-w-0 max-w-full space-y-5 lg:space-y-6">
            @foreach ($welcomeItems as $item)
                <section wire:key="dashboard-welcome-{{ $item['id'] }}" class="min-w-0 max-w-full">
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
        <div class="min-w-0 max-w-full grid gap-x-5 gap-y-5 lg:gap-y-6 lg:grid-cols-12">
            @foreach ($dashboardItems as $item)
                <section
                    wire:key="dashboard-item-{{ $item['id'] }}"
                    class="min-w-0 max-w-full {{ $widthClasses[$item['width'] ?? 'half'] ?? $widthClasses['half'] }}"
                >
                    {!! $item['content'] !!}
                </section>
            @endforeach
        </div>
    @endif
</div>