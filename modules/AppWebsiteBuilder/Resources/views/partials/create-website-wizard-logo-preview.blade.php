@props([
    'siteLogoUrl' => '',
])

<div
    class="wizard-logo-preview flex aspect-square w-full flex-col overflow-hidden rounded-[1rem] border"
    style="border-color: rgba(var(--theme-border-color-rgb), 0.65);"
>
    @if (trim((string) $siteLogoUrl) !== '')
        <img src="{{ $siteLogoUrl }}" alt="{{ __('Logo preview') }}" class="h-full w-full object-contain p-3">
    @else
        <div
            class="flex h-full w-full flex-col items-center justify-center bg-[length:12px_12px] p-4 text-center"
            style="background-image: linear-gradient(45deg, rgba(var(--theme-border-color-rgb), 0.22) 25%, transparent 25%), linear-gradient(-45deg, rgba(var(--theme-border-color-rgb), 0.22) 25%, transparent 25%), linear-gradient(45deg, transparent 75%, rgba(var(--theme-border-color-rgb), 0.22) 75%), linear-gradient(-45deg, transparent 75%, rgba(var(--theme-border-color-rgb), 0.22) 75%); background-position: 0 0, 0 6px, 6px -6px, -6px 0; background-color: color-mix(in srgb, var(--theme-surface-overlay) 90%, transparent);"
        >
            <span class="text-xs font-medium" style="color: var(--theme-muted-text-color);">{{ __('Preview') }}</span>
        </div>
    @endif
</div>