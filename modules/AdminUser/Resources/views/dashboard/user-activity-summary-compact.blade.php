@php
    $hasActivity = $logs->isNotEmpty();
    $projectCreateUrl = \Illuminate\Support\Facades\Route::has('portal.projects.create')
        ? route('portal.projects.create')
        : null;
@endphp

<section class="flex h-full flex-col overflow-hidden rounded-[1.55rem] border p-4 sm:p-5" style="border-color: rgba(var(--theme-border-color-rgb),0.55); background: var(--theme-card-background); box-shadow: 0 22px 50px -44px rgba(15,23,42,0.14);">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <p class="text-[11px] font-semibold uppercase tracking-[0.2em]" style="color: var(--theme-muted-text-color);">{{ __('Recent activity') }}</p>
        <x-ui.button :href="$route" size="sm" variant="outline" wire:navigate>{{ __('Open log') }}</x-ui.button>
    </div>

    <div class="mt-4 grid gap-3 sm:grid-cols-2">
        <div class="rounded-[1rem] border px-4 py-3" style="border-color: rgba(var(--theme-border-color-rgb),0.45); background: color-mix(in srgb, var(--theme-surface-overlay) 92%, transparent);">
            <p class="text-xl font-semibold" style="color: var(--theme-header-text-color);">{{ number_format($metrics['today'] ?? 0) }}</p>
            <p class="mt-1 text-xs" style="color: var(--theme-muted-text-color);">{{ __('Today') }}</p>
        </div>
        <div class="rounded-[1rem] border px-4 py-3" style="border-color: rgba(var(--theme-border-color-rgb),0.45); background: color-mix(in srgb, var(--theme-surface-overlay) 92%, transparent);">
            <p class="text-xl font-semibold" style="color: var(--theme-header-text-color);">{{ number_format($metrics['week'] ?? 0) }}</p>
            <p class="mt-1 text-xs" style="color: var(--theme-muted-text-color);">{{ __('Last 7 days') }}</p>
        </div>
    </div>

    <div class="mt-5 flex flex-1 flex-col">
        @if ($hasActivity)
            <div class="space-y-3">
                @foreach ($logs->take(3) as $log)
                    <div class="rounded-[1rem] border px-4 py-3" style="border-color: rgba(var(--theme-border-color-rgb),0.45); background: color-mix(in srgb, var(--theme-surface-overlay) 90%, transparent);">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.badge variant="primary">{{ $log->action }}</x-ui.badge>
                            <span class="text-xs" style="color: var(--theme-muted-text-color);">{{ $log->created_at_relative }}</span>
                        </div>
                        <p class="mt-2 text-sm leading-6" style="color: var(--theme-header-text-color);">{{ $log->description }}</p>
                    </div>
                @endforeach
            </div>
        @else
            <div class="flex flex-1 flex-col items-center justify-center rounded-[1.25rem] border border-dashed px-6 py-8 text-center" style="border-color: rgba(var(--theme-border-color-rgb),0.55); background: color-mix(in srgb, var(--theme-surface-overlay) 55%, transparent);">
                <p class="text-base font-semibold tracking-[-0.02em]" style="color: var(--theme-header-text-color);">{{ __('No activity yet') }}</p>
                <p class="mt-2 max-w-sm text-sm leading-6" style="color: var(--theme-muted-text-color);">{{ __('When your team starts working, you will see it here.') }}</p>
                @if ($projectCreateUrl)
                    <x-ui.button :href="$projectCreateUrl" size="sm" class="mt-5" wire:navigate>
                        {{ __('Create your first project') }}
                    </x-ui.button>
                @endif
            </div>
        @endif
    </div>
</section>