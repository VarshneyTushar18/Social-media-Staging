@props([
    'title',
    'description' => null,
    'badge' => null,
    'badgeIcon' => null,
    'dateLabel' => null,
    'class' => '',
])

<div
    {{ $attributes->class(['min-w-0 max-w-full overflow-hidden rounded-2xl border', $class]) }}
    style="border-color: rgba(var(--theme-border-color-rgb), 0.72); background-color: var(--theme-surface-overlay); box-shadow: 0 1px 0 rgba(var(--theme-border-color-rgb), 0.04), 0 24px 48px -40px rgba(15, 23, 42, 0.14);"
>
    <div class="flex min-h-[3.5rem] flex-col gap-4 px-5 py-5 sm:flex-row sm:items-start sm:justify-between sm:px-7 sm:py-6">
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
                @if (filled($dateLabel))
                    <span class="inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-[11px] font-medium tabular-nums" style="color: var(--theme-muted-text-color); background-color: color-mix(in srgb, var(--theme-surface-base) 92%, transparent);">
                        <i class="fa-regular fa-calendar text-[10px] opacity-70"></i>
                        {{ $dateLabel }}
                    </span>
                @endif
                @if (filled($badge))
                    <span class="inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-[11px] font-semibold" style="color: var(--theme-accent); background-color: rgba(var(--theme-accent-rgb), 0.1);">
                        @if (filled($badgeIcon))
                            <i class="{{ $badgeIcon }} text-[10px]"></i>
                        @endif
                        {{ $badge }}
                    </span>
                @endif
            </div>

            <h1 class="mt-4 text-[1.75rem] font-semibold leading-tight tracking-[-0.04em] sm:text-[2rem]" style="color: var(--theme-header-text-color);">
                {{ $title }}
            </h1>

            @if (filled($description))
                <p class="mt-2 max-w-3xl text-sm leading-6 sm:text-[15px]" style="color: var(--theme-muted-text-color);">
                    {{ $description }}
                </p>
            @endif

            @isset($hints)
                <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs" style="color: var(--theme-muted-text-color);">
                    {{ $hints }}
                </div>
            @endisset
        </div>

        @isset($actions)
            <div class="flex shrink-0 flex-wrap items-center gap-2 sm:justify-end">
                {{ $actions }}
            </div>
        @endisset
    </div>
</div>