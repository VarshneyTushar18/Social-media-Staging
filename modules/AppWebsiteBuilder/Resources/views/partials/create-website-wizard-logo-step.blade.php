<div class="wizard-logo-step mt-1 space-y-5" x-data="{ logoTab: @js(trim((string) ($logoPrompt ?? '')) !== '' ? 'ai' : (trim((string) ($siteLogoUrl ?? '')) !== '' ? 'upload' : 'ai')) }">
    <div class="wizard-logo-tabs" role="tablist" aria-label="{{ __('Logo source') }}">
        <button
            type="button"
            role="tab"
            x-on:click="logoTab = 'upload'"
            x-bind:aria-selected="logoTab === 'upload'"
            x-bind:class="logoTab === 'upload' ? 'wizard-logo-tab wizard-logo-tab--active' : 'wizard-logo-tab'"
        >
            <i class="fa-solid fa-arrow-up-from-bracket text-xs" aria-hidden="true"></i>
            <span>{{ __('Upload logo') }}</span>
        </button>
        <button
            type="button"
            role="tab"
            x-on:click="logoTab = 'ai'"
            x-bind:aria-selected="logoTab === 'ai'"
            x-bind:class="logoTab === 'ai' ? 'wizard-logo-tab wizard-logo-tab--active' : 'wizard-logo-tab'"
        >
            <i class="fa-solid fa-wand-magic-sparkles text-xs" aria-hidden="true"></i>
            <span>{{ __('Generate with AI') }}</span>
        </button>
    </div>

    <div x-show="logoTab === 'upload'" x-cloak class="wizard-logo-upload-panel" role="tabpanel">
        <div class="wizard-logo-split">
            <div class="wizard-logo-split-main">
                <div class="wizard-logo-dropzone">
                    <span class="wizard-logo-dropzone-icon" aria-hidden="true">
                        <i class="fa-solid fa-arrow-up-from-bracket"></i>
                    </span>
                    <p class="wizard-logo-dropzone-title">{{ __('Drag and drop your logo here') }}</p>
                    <p class="wizard-logo-dropzone-help">{{ __('PNG or JPG, square works best. Optional.') }}</p>

                    <div class="wizard-logo-file-picker wizard-logo-dropzone-picker">
                        <x-appwebsitebuilder::website-editor-image
                            wire:model.live="siteLogoUrl"
                            :label="__('Logo')"
                            :preview-url="$siteLogoUrl"
                            :help="null"
                            :hide-label="true"
                            :picker-button-label="__('Choose from Files')"
                        />
                    </div>
                </div>
            </div>

            <aside class="wizard-logo-aside wizard-logo-aside--preview-only">
                @include('appwebsitebuilder::partials.create-website-wizard-logo-preview', [
                    'siteLogoUrl' => $siteLogoUrl,
                ])
            </aside>
        </div>
    </div>

    <div x-show="logoTab === 'ai'" x-cloak class="wizard-logo-ai-panel" role="tabpanel">
        <div class="wizard-logo-split">
            <div class="wizard-logo-split-main space-y-3">
                <div class="wizard-logo-prompt-header">
                    <label for="website-logo-prompt" class="wizard-logo-field-label">{{ __('Logo prompt') }}</label>
                    <x-ui.button
                        type="button"
                        variant="outline"
                        class="wizard-logo-ai-prompt-btn h-9 shrink-0 px-3"
                        wire:click="suggestLogoPromptWithAi"
                        wire:loading.attr="disabled"
                        wire:target="suggestLogoPromptWithAi"
                        :disabled="$isSuggestingLogoPrompt"
                    >
                        <span wire:loading.remove wire:target="suggestLogoPromptWithAi"><i class="fa-solid fa-wand-magic-sparkles mr-1.5 text-[11px]"></i>{{ __('AI prompt') }}</span>
                        <span wire:loading wire:target="suggestLogoPromptWithAi">{{ __('AI prompt…') }}</span>
                    </x-ui.button>
                </div>
                @error('suggestLogoPrompt')
                    <x-ui.alert variant="warning" :description="$message" inline />
                @enderror
                <textarea
                    id="website-logo-prompt"
                    wire:model="logoPrompt"
                    rows="7"
                    maxlength="500"
                    placeholder="{{ __('e.g. Minimal geometric emblem for a square brand icon. Flat vector style, no words or letters.') }}"
                    class="wizard-step-textarea wizard-logo-prompt-input"
                ></textarea>
                @error('logoPrompt')
                    <p class="text-sm font-medium" style="color: var(--theme-danger-color);">{{ $message }}</p>
                @enderror
                @error('generateLogo')
                    <x-ui.alert variant="warning" :description="$message" inline />
                @enderror
                @if (! ($aiImagesEnabled ?? false))
                    <x-ui.alert
                        variant="info"
                        :description="__('AI image generation is off in admin settings. You can still write or AI-suggest a logo prompt; it will be used when images are enabled, or when you generate the full site if a logo image is not uploaded.')"
                        inline
                    />
                @endif
            </div>

            <aside class="wizard-logo-aside">
                @include('appwebsitebuilder::partials.create-website-wizard-logo-preview', [
                    'siteLogoUrl' => $siteLogoUrl,
                ])

                <x-ui.button
                    type="button"
                    class="wizard-logo-aside-action h-11 w-full justify-center"
                    wire:click="generateWizardLogo"
                    wire:loading.attr="disabled"
                    wire:target="generateWizardLogo"
                    :disabled="$isGeneratingLogo || ! ($aiImagesEnabled ?? false)"
                >
                    <span wire:loading.remove wire:target="generateWizardLogo"><i class="fa-solid fa-wand-magic-sparkles mr-2 text-xs"></i>{{ __('Generate logo') }}</span>
                    <span wire:loading wire:target="generateWizardLogo">{{ __('Generating…') }}</span>
                </x-ui.button>
            </aside>
        </div>
    </div>

    @include('appwebsitebuilder::partials.create-website-wizard-footer', [
        'backAction' => 'backToSiteNameStep',
        'nextAction' => 'continueFromLogo',
        'nextTarget' => 'continueFromLogo',
        'showSkip' => true,
    ])
</div>