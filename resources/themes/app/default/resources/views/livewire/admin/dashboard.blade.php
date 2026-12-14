@php
    $widthClasses = [
        'compact' => 'lg:col-span-4',
        'half' => 'lg:col-span-6',
        'wide' => 'lg:col-span-8',
        'full' => 'lg:col-span-12',
    ];

    $adminUser = auth()->user();
    $adminName = $adminUser?->name ?: __('Administrator');
    $todayLabel = now()->translatedFormat('d M Y');
@endphp

<div class="space-y-6 lg:space-y-7">
    <x-ui.dashboard-hero
        :date-label="$todayLabel"
        :badge="__('Admin')"
        badge-icon="fa-solid fa-shield-check"
        :title="__('Welcome back, :name', ['name' => $adminName])"
        :description="__('Platform health, revenue, users, content, and AI workflows at a glance.')"
    >
        <x-slot:hints>
            <span>{{ __('Snapshots surface shifts early') }}</span>
        </x-slot:hints>
        <x-slot:actions>
            <x-ui.button :href="route('admin-users.index')" size="sm" wire:navigate>{{ __('Users') }}</x-ui.button>
            <x-ui.button :href="route('admin-support.index')" variant="outline" size="sm" wire:navigate>{{ __('Support') }}</x-ui.button>
            <x-ui.button :href="route('admin-plans.index')" variant="outline" size="sm" wire:navigate>{{ __('Plans') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.dashboard-hero>

    @if (($welcomeItems ?? []) !== [])
        <div class="space-y-7 lg:space-y-8">
            @foreach ($welcomeItems as $item)
                <section>
                    {!! $item['content'] !!}
                </section>
            @endforeach
        </div>
    @endif

    @if ($dashboardItems === [])
        <x-ui.empty
            :title="__('No dashboard items registered')"
            :description="__('Start by registering widgets from admin modules with register_admin_dashboard_item().')"
        />
    @else
        <div class="grid gap-x-5 gap-y-6 lg:gap-y-7 lg:grid-cols-12">
            @foreach ($dashboardItems as $item)
                <section class="{{ $widthClasses[$item['width'] ?? 'half'] ?? $widthClasses['half'] }}">
                    {!! $item['content'] !!}
                </section>
            @endforeach
        </div>
    @endif
</div>
