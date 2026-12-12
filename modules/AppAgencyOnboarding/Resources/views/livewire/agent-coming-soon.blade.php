@php
    $label = (string) ($agent['label'] ?? __('Agent'));
    $short = (string) ($agent['short'] ?? '?');
    $color = (string) ($agent['color'] ?? 'var(--theme-accent)');
    $description = (string) ($agent['description'] ?? '');
@endphp

<div class="mx-auto max-w-lg space-y-6 py-8">
    <x-ui.card class="p-8 text-center sm:p-10">
        <span
            class="mx-auto inline-flex h-16 w-16 items-center justify-center rounded-2xl text-lg font-bold text-white"
            style="background: {{ $color }};"
        >{{ $short }}</span>
        <p class="mt-6 text-[11px] font-semibold uppercase tracking-[0.22em]" style="color: var(--theme-muted-text-color);">{{ __('Coming soon') }}</p>
        <h1 class="mt-2 text-2xl font-semibold tracking-tight" style="color: var(--theme-header-text-color);">{{ $label }}</h1>
        @if ($description !== '')
            <p class="mt-3 text-sm leading-relaxed" style="color: var(--theme-muted-text-color);">{{ $description }}</p>
        @endif
        <p class="mt-4 text-sm leading-relaxed" style="color: var(--theme-muted-text-color);">
            {{ __('This agent is in development. Social Media and Website Builder are available now from the sidebar.') }}
        </p>
        <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:justify-center">
            <x-ui.button href="{{ route('portal.dashboard') }}" wire:navigate>
                {{ __('Back to workspace') }}
            </x-ui.button>
        </div>
    </x-ui.card>
</div>