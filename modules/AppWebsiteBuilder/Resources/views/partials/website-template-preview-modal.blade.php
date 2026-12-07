@props([
    'previewTemplateName' => '',
    'previewContentReady' => false,
    'previewTemplateContent' => [],
    'previewSite' => null,
    'useTemplateAction' => 'usePreviewedTemplate',
    'useTemplateWireTarget' => 'usePreviewedTemplate',
    'errorKey' => 'useTemplate',
    'previewShellKey' => 'template-preview-shell',
])

<template x-teleport="body">
    <div
        x-show="previewOpen"
        x-cloak
        class="fixed inset-0 z-[200] flex flex-col"
        wire:key="{{ $previewShellKey }}"
    >
        <div
            class="absolute inset-0 bg-slate-950/70 backdrop-blur-sm"
            x-on:click="closePreview()"
        ></div>

        <div class="relative flex min-h-0 flex-1 flex-col" style="background-color: var(--theme-surface-base);">
            <div
                class="relative z-10 flex shrink-0 flex-wrap items-center justify-between gap-3 border-b px-4 py-3 sm:px-6"
                style="border-color: var(--theme-border-color); background-color: var(--theme-surface-overlay);"
            >
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wide" style="color: var(--theme-muted-text-color);">{{ __('Template preview') }}</p>
                    <p class="truncate font-semibold" style="color: var(--theme-header-text-color);">{{ $previewTemplateName }}</p>
                </div>
                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <x-ui.button
                        type="button"
                        variant="outline"
                        size="sm"
                        class="shrink-0"
                        x-on:click="closePreview()"
                    >
                        <i class="fa-solid fa-xmark"></i>
                        {{ __('Close') }}
                    </x-ui.button>
                    <x-ui.button
                        type="button"
                        size="sm"
                        class="min-w-[11.25rem] shrink-0"
                        wire:click="{{ $useTemplateAction }}"
                        wire:loading.attr="disabled"
                        wire:target="{{ $useTemplateWireTarget }}"
                    >
                        <span class="inline-flex items-center justify-center gap-2">
                            <i
                                wire:loading
                                wire:target="{{ $useTemplateWireTarget }}"
                                class="fa-solid fa-spinner fa-spin text-xs"
                                aria-hidden="true"
                            ></i>
                            <span>{{ __('Use this template') }}</span>
                        </span>
                    </x-ui.button>
                </div>
                @error($errorKey)
                    <p class="w-full px-4 pb-2 text-sm font-medium sm:px-6" style="color: var(--theme-danger-color);">{{ $message }}</p>
                @enderror
            </div>

            <div class="relative z-10 min-h-0 flex-1 overflow-y-auto overflow-x-hidden bg-slate-100 dark:bg-slate-950">
                <div class="mx-auto min-h-full max-w-[1200px] bg-white shadow-xl">
                    @if (! $previewContentReady)
                        <div class="flex min-h-[50vh] flex-col items-center justify-center gap-3 p-12 text-center">
                            <i class="fa-solid fa-spinner fa-spin text-2xl" style="color: var(--theme-accent);" aria-hidden="true"></i>
                            <p class="text-sm font-medium" style="color: var(--theme-muted-text-color);">{{ __('Loading template preview…') }}</p>
                        </div>
                    @else
                        @include('appwebsitebuilder::partials.landing-site', [
                            'site' => $previewSite,
                            'content' => $previewTemplateContent,
                        ])
                    @endif
                </div>
            </div>
        </div>
    </div>
</template>