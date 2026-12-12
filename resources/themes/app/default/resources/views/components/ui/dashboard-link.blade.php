@props([
    'href',
    'icon' => null,
])

<a
    href="{{ $href }}"
    {{ $attributes->class(['inline-flex items-center gap-1.5 text-sm font-semibold transition-opacity hover:opacity-80']) }}
    style="color: var(--theme-accent);"
    wire:navigate
>
    @if (filled($icon))
        <i class="{{ $icon }} text-[13px] opacity-80"></i>
    @endif
    {{ $slot }}
    <i class="fa-solid fa-arrow-right text-[10px] opacity-70"></i>
</a>