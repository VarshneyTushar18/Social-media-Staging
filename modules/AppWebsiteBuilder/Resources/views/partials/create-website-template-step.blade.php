@props([
    'templates',
    'siteType',
    'step',
    'buildPath',
    'isCreatingFromTemplate' => false,
    'creatingTemplateId' => null,
])

@php
    $templateCount = count($templates ?? []);
@endphp

<div class="relative w-full min-w-0">
    <x-ui.card padding="none" class="w-full p-4 sm:p-5 lg:p-6">
        @include('appwebsitebuilder::partials.create-website-progress', ['step' => $step, 'buildPath' => $buildPath])

        @include('appwebsitebuilder::partials.create-website-template-picker', [
            'templates' => $templates,
            'siteType' => $siteType,
            'isCreatingFromTemplate' => $isCreatingFromTemplate,
            'creatingTemplateId' => $creatingTemplateId,
            'showChangeType' => true,
        ])

        <div
            class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t pt-4"
            style="border-color: rgba(var(--theme-border-color-rgb), 0.55);"
        >
            <button
                type="button"
                wire:click="backToTypeStep"
                class="text-sm font-medium transition hover:opacity-80"
                style="color: var(--theme-muted-text-color);"
                @disabled($isCreatingFromTemplate)
            >
                <i class="fa-solid fa-arrow-left mr-1 text-xs"></i>
                {{ __('Back to type') }}
            </button>
            @if ($templateCount > 0)
                <p class="text-sm font-medium tabular-nums" style="color: var(--theme-muted-text-color);">
                    {{ __(':count templates', ['count' => $templateCount]) }}
                </p>
            @endif
        </div>
    </x-ui.card>
</div>