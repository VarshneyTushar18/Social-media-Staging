<x-ui.card class="flex max-h-[calc(75vh+4rem)] min-h-0 flex-col overflow-hidden p-4 sm:p-5 lg:sticky lg:top-4">
    <div class="mb-4 flex items-start justify-between gap-3">
        <div class="min-w-0">
            <h2 class="text-base font-semibold" style="color: var(--theme-header-text-color);">
                <i class="fa-solid fa-wand-magic-sparkles mr-1.5 text-sm" style="color: var(--theme-accent);" aria-hidden="true"></i>
                {{ __('Edit with AI') }}
            </h2>
            <p class="mt-1 text-sm leading-relaxed" style="color: var(--theme-muted-text-color);">
                {{ __('Describe anything to change—text, icons, colors, layout (e.g. photos instead of icons), or new hero/about/contact images.') }}
            </p>
        </div>
        <button
            type="button"
            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg transition hover:bg-black/5 dark:hover:bg-white/10"
            wire:click="closeAiEditPanel"
            title="{{ __('Close') }}"
            aria-label="{{ __('Close') }}"
        >
            <i class="fa-solid fa-xmark" style="color: var(--theme-muted-text-color);"></i>
        </button>
    </div>

    <form wire:submit="applyAiEdit" class="flex min-h-0 flex-1 flex-col gap-4">
        <x-ui.textarea
            wire:model.live.debounce.300ms="aiEditPrompt"
            :label="__('What should change?')"
            rows="10"
            maxlength="2000"
            placeholder="{{ __('Example: Use a blue color scheme, switch services to photo cards, rewrite all copy in a friendlier tone, change service icons to cloud and shield, regenerate the hero image.') }}"
        />

        <p class="text-xs leading-relaxed" style="color: var(--theme-muted-text-color);">
            {{ __('Uses AI edit credits per apply. Regenerating the logo, hero, about, or contact images uses AI edit image regeneration credits (per image) when Admin → AI Image is enabled.') }}
        </p>

        <div class="mt-auto flex flex-col gap-2 border-t pt-4" style="border-color: rgba(var(--theme-border-color-rgb), 0.45);">
            <x-ui.button type="submit" class="w-full justify-center" wire:loading.attr="disabled" wire:target="applyAiEdit">
                <span wire:loading.remove wire:target="applyAiEdit">
                    <i class="fa-solid fa-sparkles mr-1.5 text-[11px]" aria-hidden="true"></i>
                    {{ __('Apply changes') }}
                </span>
                <span wire:loading wire:target="applyAiEdit">
                    <i class="fa-solid fa-spinner fa-spin mr-1.5" aria-hidden="true"></i>
                    {{ __('Updating…') }}
                </span>
            </x-ui.button>
        </div>
    </form>
</x-ui.card>