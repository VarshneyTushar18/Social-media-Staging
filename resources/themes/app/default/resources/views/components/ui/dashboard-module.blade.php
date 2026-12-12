@props([
    'eyebrow' => null,
    'title' => null,
    'description' => null,
    'class' => '',
])

<section {{ $attributes->class(['min-w-0 max-w-full space-y-3', $class]) }}>
    @if (filled($title) || filled($description) || filled($eyebrow) || isset($actions))
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div class="min-w-0 max-w-3xl">
                @if (filled($eyebrow))
                    <p class="text-[11px] font-semibold uppercase tracking-[0.14em]" style="color: var(--theme-muted-text-color);">{{ $eyebrow }}</p>
                @endif

                @if (filled($title))
                    <h3 class="mt-1.5 text-lg font-semibold tracking-[-0.03em] sm:text-xl" style="color: var(--theme-header-text-color);">{{ $title }}</h3>
                @endif

                @if (filled($description))
                    <p class="mt-1.5 text-sm leading-6" style="color: var(--theme-muted-text-color);">{{ $description }}</p>
                @endif
            </div>

            @isset($actions)
                <div class="flex flex-wrap items-center gap-2">
                    {{ $actions }}
                </div>
            @endisset
        </div>
    @endif

    {{ $slot }}
</section>