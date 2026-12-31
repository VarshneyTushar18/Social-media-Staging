@php
    $hasActivity = $logs->isNotEmpty();
    $todayCount = (int) ($metrics['today'] ?? 0);
    $weekCount = (int) ($metrics['week'] ?? 0);
    $loadedCount = (int) ($metrics['loaded'] ?? $logs->count());
@endphp

<section
    class="flex h-full min-h-0 flex-col overflow-hidden rounded-[1.55rem] border px-5 py-6 sm:px-7 sm:py-7"
    style="border-color: rgba(var(--theme-border-color-rgb), 0.55); background: var(--theme-card-background); box-shadow: 0 22px 50px -44px rgba(15, 23, 42, 0.16);"
>
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0 flex-1">
            <h2 class="text-lg font-semibold tracking-[-0.03em]" style="color: var(--theme-header-text-color);">{{ __('Recent activity') }}</h2>
            <p class="mt-1 text-sm leading-5" style="color: var(--theme-muted-text-color);">{{ __('Your account actions, day by day.') }}</p>
        </div>
        <div class="flex shrink-0 flex-wrap items-center justify-end gap-2">
            @include('adminuser::dashboard.partials.portal-activity-clear')
            <x-ui.button :href="$route" size="sm" wire:navigate>{{ __('Open log') }}</x-ui.button>
        </div>
    </div>

    <div class="mt-5 grid gap-2.5 sm:grid-cols-3">
        @foreach ([
            ['value' => $todayCount, 'label' => __('Today')],
            ['value' => $weekCount, 'label' => __('Last 7 days')],
            ['value' => $loadedCount, 'label' => __('Entries loaded')],
        ] as $stat)
            <div
                class="rounded-[1rem] border px-3 py-3.5 text-center"
                style="border-color: rgba(var(--theme-border-color-rgb), 0.45); background: color-mix(in srgb, var(--theme-surface-overlay) 90%, transparent);"
            >
                <p class="text-xl font-semibold tracking-[-0.03em] sm:text-[1.35rem]" style="color: var(--theme-header-text-color);">{{ number_format($stat['value']) }}</p>
                <p class="mt-1 text-[11px] leading-4" style="color: var(--theme-muted-text-color);">{{ $stat['label'] }}</p>
            </div>
        @endforeach
    </div>

    @if ($hasActivity)
        <ul class="mt-5 flex-1 space-y-3">
            @foreach ($logs->take(3) as $log)
                <li
                    class="rounded-[1.1rem] border px-4 py-3.5"
                    style="border-color: rgba(var(--theme-border-color-rgb), 0.45); background: color-mix(in srgb, var(--theme-surface-overlay) 90%, transparent);"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ $log->action }}</p>
                        <p class="text-xs" style="color: var(--theme-muted-text-color);">{{ $log->created_at_relative }}</p>
                    </div>
                    <p class="mt-1.5 text-sm leading-6" style="color: var(--theme-muted-text-color);">{{ $log->description }}</p>
                </li>
            @endforeach
        </ul>
    @else
        <div
            class="mt-5 flex flex-1 flex-col items-center justify-center rounded-[1.2rem] border border-dashed px-5 py-10 text-center lg:min-h-[14rem]"
            style="border-color: rgba(var(--theme-border-color-rgb), 0.55); background: color-mix(in srgb, var(--theme-surface-overlay) 85%, transparent);"
        >
            <p class="text-base font-semibold" style="color: var(--theme-header-text-color);">{{ __('No activity recorded yet') }}</p>
            <p class="mt-2 max-w-md text-sm leading-6" style="color: var(--theme-muted-text-color);">
                {{ __('Your actions will appear here.') }}
            </p>
        </div>
    @endif
</section>