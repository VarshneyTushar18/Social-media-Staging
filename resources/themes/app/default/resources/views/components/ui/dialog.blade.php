@props([
    'title' => null,
    'description' => null,
    'width' => 'lg',
    'dismissible' => false,
    'lockBackground' => true,
])

@php
    $widths = [
        'sm' => 'max-w-[26rem]',
        'md' => 'max-w-lg',
        'lg' => 'max-w-2xl',
        'xl' => 'max-w-4xl',
    ];

    $hasBodyContent = trim((string) $slot) !== '';
@endphp

<div
    x-data="{ open: false }"
    x-init="
        @if ($lockBackground)
            $watch('open', (isOpen) => window.uiOverlayBackgroundScroll?.sync(Boolean(isOpen)));
        @endif
    "
    {{ $attributes }}
>
    <div x-on:click="open = true">
        {{ $trigger ?? '' }}
    </div>

    <template x-teleport="body">
        <div
            x-cloak
            x-show="open"
            data-ui-modal-layer
            class="fixed inset-0 flex items-center justify-center overflow-hidden p-4 sm:p-6"
            style="position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 9999; width: 100%; height: 100%; min-height: 100vh; min-height: 100dvh;"
            x-on:keydown.escape.window="open = false"
            role="dialog"
            aria-modal="true"
        >
            <div class="absolute inset-0 bg-white/55 dark:bg-slate-950/70" style="top: 0; right: 0; bottom: 0; left: 0; min-height: 100vh; min-height: 100dvh;" x-on:click="open = false"></div>

            <div
                x-show="open"
                x-transition.opacity
                class="relative z-[1] flex max-h-[calc(100dvh-2rem)] w-full min-h-0 {{ $widths[$width] ?? $widths['lg'] }} flex-col"
            >
                <div class="flex max-h-full min-h-0 flex-col overflow-hidden rounded-[1.15rem] border shadow-[0_32px_80px_-34px_rgba(15,23,42,0.32)]" style="border-color: color-mix(in srgb, var(--theme-border-color) 58%, transparent); background-color: var(--theme-surface-overlay);">
                    @if ($title || $description)
                        <div class="flex shrink-0 items-start justify-between gap-4 border-b px-5 py-4 sm:px-6 sm:py-5" style="border-color: color-mix(in srgb, var(--theme-border-color) 52%, transparent);">
                            <div class="min-w-0">
                                @if ($title)
                                    <h3 class="text-[1.05rem] font-semibold tracking-[-0.02em]" style="color: var(--theme-header-text-color);">{{ $title }}</h3>
                                @endif
                                @if ($description)
                                    <p class="mt-2 text-[15px] leading-7" style="color: var(--theme-muted-text-color);">{{ $description }}</p>
                                @endif
                            </div>

                            @if ($dismissible)
                                <button type="button" class="transition" style="color: var(--theme-muted-text-color);" x-on:click="open = false">
                                    <i class="fa-solid fa-xmark text-lg"></i>
                                </button>
                            @endif
                        </div>
                    @endif

                    @if ($hasBodyContent)
                        <div data-ui-modal-scroll class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-5 py-4 sm:px-6 sm:py-5" style="overscroll-behavior: contain; -webkit-overflow-scrolling: touch;">
                            {{ $slot }}
                        </div>
                    @endif

                    @if (isset($footer))
                        <div class="shrink-0 border-t px-5 py-4 sm:px-6" style="border-color: color-mix(in srgb, var(--theme-border-color) 52%, transparent); background-color: color-mix(in srgb, var(--theme-surface-soft) 88%, transparent);">
                            {{ $footer }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </template>
</div>