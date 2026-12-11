@props([
    'label',
    'labelIcon' => null,
    'status' => null,
    'title',
    'description' => null,
])

<div class="flex flex-col gap-4 border-b pb-5 sm:flex-row sm:items-start sm:justify-between" style="border-color: rgba(var(--theme-border-color-rgb), 0.55);">
    <div class="min-w-0">
        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-1.5 rounded-md px-2 py-0.5 text-[10px] font-semibold uppercase tracking-[0.12em]" style="color: var(--theme-accent); background-color: rgba(var(--theme-accent-rgb), 0.1);">
                @if (filled($labelIcon))
                    <i class="{{ $labelIcon }} text-[10px]"></i>
                @endif
                {{ $label }}
            </span>
            @if (filled($status))
                <span class="inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-[10px] font-semibold" style="color: var(--theme-success-color); background-color: rgba(var(--theme-success-color-rgb), 0.1);">
                    <span class="h-1.5 w-1.5 rounded-full" style="background-color: currentColor;"></span>
                    {{ $status }}
                </span>
            @endif
        </div>
        <h3 class="mt-3 text-lg font-semibold tracking-[-0.03em] sm:text-xl" style="color: var(--theme-header-text-color);">{{ $title }}</h3>
        @if (filled($description))
            <p class="mt-1.5 max-w-2xl text-sm leading-6" style="color: var(--theme-muted-text-color);">{{ $description }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="flex flex-wrap items-center gap-3 sm:shrink-0 sm:justify-end">
            {{ $actions }}
        </div>
    @endisset
</div>