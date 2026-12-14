@php
    $widthClasses = [
        'compact' => 'lg:col-span-4',
        'half' => 'lg:col-span-6',
        'wide' => 'lg:col-span-8',
        'full' => 'lg:col-span-12',
    ];
@endphp

<div class="min-w-0 max-w-full space-y-6 lg:space-y-7">
    @if (($welcomeItems ?? []) !== [])
        <div class="min-w-0 max-w-full space-y-6">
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
        <div class="min-w-0 max-w-full grid gap-x-5 gap-y-6 lg:gap-y-7 lg:grid-cols-12">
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