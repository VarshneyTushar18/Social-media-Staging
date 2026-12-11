@props([
    'class' => '',
    'padding' => true,
])

<div
    {{ $attributes->class([
        'min-w-0 max-w-full overflow-hidden rounded-2xl border',
        $class,
    ]) }}
    style="border-color: rgba(var(--theme-border-color-rgb), 0.72); background-color: var(--theme-surface-overlay); box-shadow: 0 1px 0 rgba(var(--theme-border-color-rgb), 0.04), 0 20px 40px -36px rgba(15, 23, 42, 0.12);"
>
    <div @class(['min-w-0', 'p-5 sm:p-6' => $padding])>
        {{ $slot }}
    </div>
</div>