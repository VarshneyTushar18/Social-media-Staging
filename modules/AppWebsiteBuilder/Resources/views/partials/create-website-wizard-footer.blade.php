@props([
    'backAction',
    'nextType' => 'button',
    'nextAction' => null,
    'nextLabel' => null,
    'nextTarget' => null,
    'nextDisabled' => false,
    'nextLoading' => false,
    'nextLoadingLabel' => null,
    'showSkip' => false,
    'skipAction' => 'continueFromLogo',
    'skipTarget' => 'continueFromLogo',
])

@php
    $nextLabel = $nextLabel ?? __('Next');
    $nextLoadingLabel = $nextLoadingLabel ?? __('Working…');
@endphp

<div
    class="wizard-footer mt-6 flex flex-col gap-3 border-t pt-5 sm:flex-row sm:items-center sm:justify-between"
    style="border-color: rgba(var(--theme-border-color-rgb), 0.55);"
>
    <x-ui.button type="button" variant="outline" wire:click="{{ $backAction }}" class="h-11 min-w-[7.5rem] justify-center">
        <i class="fa-solid fa-arrow-left mr-2 text-xs"></i>{{ __('Back') }}
    </x-ui.button>

    <div class="flex flex-col-reverse items-stretch gap-3 sm:flex-row sm:items-center sm:justify-end">
        @if ($showSkip)
            <button
                type="button"
                wire:click="{{ $skipAction }}"
                wire:loading.attr="disabled"
                wire:target="{{ $skipTarget }}"
                class="wizard-skip-link"
            >
                {{ __('Skip for now') }}
            </button>
        @endif

        @if ($nextType === 'submit')
            <x-ui.button
                type="submit"
                class="h-11 min-w-[8.5rem] justify-center"
                wire:loading.attr="disabled"
                wire:target="{{ $nextTarget }}"
                :disabled="$nextDisabled"
            >
                @if ($nextLoading && $nextTarget)
                    <span wire:loading.remove wire:target="{{ $nextTarget }}">{{ $nextLabel }}</span>
                    <span wire:loading wire:target="{{ $nextTarget }}">{{ $nextLoadingLabel }}</span>
                @else
                    {{ $nextLabel }}
                @endif
            </x-ui.button>
        @else
            <x-ui.button
                type="button"
                wire:click="{{ $nextAction }}"
                class="h-11 min-w-[8.5rem] justify-center"
                wire:loading.attr="disabled"
                wire:target="{{ $nextTarget }}"
                :disabled="$nextDisabled"
            >
                @if ($nextLoading && $nextTarget)
                    <span wire:loading.remove wire:target="{{ $nextTarget }}">{{ $nextLabel }}</span>
                    <span wire:loading wire:target="{{ $nextTarget }}">{{ $nextLoadingLabel }}</span>
                @else
                    {{ $nextLabel }}
                @endif
            </x-ui.button>
        @endif
    </div>
</div>