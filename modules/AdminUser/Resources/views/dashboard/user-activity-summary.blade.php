@php
    $hasActivity = $logs->isNotEmpty();
@endphp

<section
    class="overflow-hidden rounded-[1.55rem] border px-5 py-6 sm:px-7 sm:py-7"
    style="border-color: rgba(var(--theme-border-color-rgb), 0.55); background: var(--theme-card-background); box-shadow: 0 22px 50px -44px rgba(15, 23, 42, 0.16);"
>
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <h2 class="text-lg font-semibold tracking-[-0.03em]" style="color: var(--theme-header-text-color);">{{ __('Recent activity') }}</h2>
            <p class="mt-1 text-sm" style="color: var(--theme-muted-text-color);">{{ __('Your actions, day by day.') }}</p>
        </div>
        <x-ui.button :href="$route" size="sm" variant="outline" wire:navigate>{{ __('Open log') }}</x-ui.button>
    </div>

    @if ($hasActivity)
        <ul class="mt-6 space-y-3">
            @foreach ($logs->take(5) as $log)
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
            class="mt-6 flex min-h-[10rem] flex-col items-center justify-center rounded-[1.2rem] border border-dashed px-6 py-10 text-center"
            style="border-color: rgba(var(--theme-border-color-rgb), 0.55); background: color-mix(in srgb, var(--theme-surface-overlay) 85%, transparent);"
        >
            <p class="text-base font-semibold" style="color: var(--theme-header-text-color);">{{ __('No activity yet') }}</p>
            <p class="mt-2 max-w-md text-sm leading-6" style="color: var(--theme-muted-text-color);">
                {{ __('Create a post or upload a file and it will appear here.') }}
            </p>
        </div>
    @endif
</section>