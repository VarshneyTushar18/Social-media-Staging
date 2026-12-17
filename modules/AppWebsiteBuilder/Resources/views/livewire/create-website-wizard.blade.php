<div class="website-create-wizard space-y-3">
    @if ($isGenerating && $buildPath === 'ai')
        @include('appwebsitebuilder::partials.website-generation-progress-overlay', [
            'aiImagesEnabled' => $aiImagesEnabled ?? false,
        ])
    @endif

    @include('appwebsitebuilder::partials.website-builder-session-toasts')
    <x-ui.sub-header
        :eyebrow="$projectName.' / '.__('Website Builder')"
        :title="match (true) {
            $step === 1 => __('How do you want to create your website?'),
            $step === 2 && $buildPath === 'template' => __('What type of website do you want to create?'),
            $step === 3 && $buildPath === 'template' => __('Pick a template'),
            $step === $aiStepSiteName && $buildPath === 'ai' => __('Site name'),
            $step === $aiStepLogo && $buildPath === 'ai' => __('Site logo'),
            $step === $aiStepDescribe && $buildPath === 'ai' => __('Describe your site'),
            $step === $aiStepPages && $buildPath === 'ai' => __('Ready to generate?'),
            default => __('Add new website'),
        }"
        :description="match (true) {
            $step === 1 => __('Start with AI and your own prompt, or pick a designer template.'),
            $step === 2 && $buildPath === 'template' => __('Enter your business or site type. We will tailor templates to match.'),
            $step === 3 && $buildPath === 'template' => __('Pick a layout. You can change colors, text and images in the editor.'),
            $step === $aiStepSiteName && $buildPath === 'ai' => __('This name appears in the header, footer, and browser tab.'),
            $step === $aiStepLogo && $buildPath === 'ai' => __('Generate a logo with AI or upload your own. You can skip and add one later.'),
            $step === $aiStepDescribe && $buildPath === 'ai' => __('Tell AI about your business. Use AI prompt to expand a short idea.'),
            $step === $aiStepPages && $buildPath === 'ai' => __('Check the details below. Everything looks good? Hit generate.'),
            default => '',
        }"
    />

    @if ($step === 3 && $buildPath === 'template')
        @include('appwebsitebuilder::partials.create-website-template-step', [
            'templates' => $templates,
            'siteType' => $siteType,
            'step' => $step,
            'buildPath' => $buildPath,
            'isCreatingFromTemplate' => $isCreatingFromTemplate,
            'creatingTemplateId' => $creatingTemplateId,
        ])
    @else
        @php
            $wizardCardWidth = $buildPath === 'ai' && in_array($step, [$aiStepLogo, $aiStepPages], true)
                ? 'max-w-4xl'
                : 'max-w-3xl';
        @endphp
        <div @class(['mx-auto w-full', $wizardCardWidth])>
            <x-ui.card padding="none" class="wizard-main-card p-4 sm:p-5 lg:p-6">
                @include('appwebsitebuilder::partials.create-website-progress', ['step' => $step, 'buildPath' => $buildPath])

                @if ($step === 1)
                    <div class="mt-2 space-y-3" x-data="{ pendingPath: @entangle('pendingBuildPath').live }">
                        @error('method')
                            <x-ui.alert variant="warning" :description="$message" inline />
                        @enderror
                        <button
                            type="button"
                            @click="pendingPath = 'ai'"
                            :class="pendingPath === 'ai' ? 'wizard-method-option--selected' : ''"
                            class="wizard-method-option group w-full rounded-[var(--theme-card-radius,0.875rem)] border p-4 text-left sm:p-5"
                        >
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                                <div class="space-y-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span
                                            class="inline-flex h-8 items-center rounded-lg px-2.5 text-[11px] font-bold uppercase tracking-wide text-white"
                                            style="background: var(--theme-accent);"
                                        >{{ __('AI') }}</span>
                                        <span
                                            class="rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wide"
                                            style="background: rgba(var(--theme-accent-rgb), 0.14); color: var(--theme-accent);"
                                        >{{ __('Recommended') }}</span>
                                    </div>
                                    <p class="text-lg font-semibold" style="color: var(--theme-header-text-color);">
                                        {{ __('Create with your prompt') }}
                                    </p>
                                    <p class="text-sm leading-relaxed" style="color: var(--theme-muted-text-color);">
                                        {{ __('Describe your business. AI generates layout, copy, and images from your words.') }}
                                    </p>
                                </div>
                                <span
                                    class="inline-flex h-16 w-16 shrink-0 items-center justify-center rounded-xl text-xl transition duration-200 group-hover:scale-105"
                                    style="background: rgba(var(--theme-accent-rgb), 0.12); color: var(--theme-accent);"
                                >
                                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                                </span>
                            </div>
                        </button>

                        <button
                            type="button"
                            @click="pendingPath = 'template'"
                            :class="pendingPath === 'template' ? 'wizard-method-option--selected' : ''"
                            class="wizard-method-option group w-full rounded-[var(--theme-card-radius,0.875rem)] border p-4 text-left sm:p-5"
                        >
                            <div class="flex items-start gap-4">
                                <span
                                    class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl transition duration-200 group-hover:scale-105"
                                    style="background: rgba(var(--theme-accent-rgb), 0.1); color: var(--theme-accent);"
                                >
                                    <i class="fa-solid fa-layer-group"></i>
                                </span>
                                <div>
                                    <p class="text-lg font-semibold" style="color: var(--theme-header-text-color);">
                                        {{ __('Start with a template') }}
                                    </p>
                                    <p class="mt-1 text-sm leading-relaxed" style="color: var(--theme-muted-text-color);">
                                        {{ __('Choose a designer layout, then pick templates for your business type.') }}
                                    </p>
                                </div>
                            </div>
                        </button>
                    </div>
                    <div class="mt-5 flex flex-col gap-3 border-t pt-4 sm:flex-row sm:items-center sm:justify-end" style="border-color: rgba(var(--theme-border-color-rgb), 0.55);">
                        <x-ui.button
                            type="button"
                            wire:click="continueFromMethod"
                            wire:loading.attr="disabled"
                            wire:target="continueFromMethod"
                            class="h-11 min-w-[8.5rem] justify-center"
                        >
                            {{ __('Next') }}
                        </x-ui.button>
                    </div>
                @elseif ($step === 2 && $buildPath === 'template')
                    <div class="mt-4 space-y-4">
                        <x-ui.input
                            wire:model.live.debounce.300ms="siteType"
                            :label="__('Website type')"
                            placeholder="{{ __('e.g. E-commerce Store') }}"
                            maxlength="120"
                            autocomplete="off"
                        />
                        @error('siteType')
                            <x-ui.alert variant="warning" :description="$message" inline />
                        @enderror

                        <div>
                            <p class="text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ __('Examples') }}</p>
                            <p class="mt-1 text-xs" style="color: var(--theme-muted-text-color);">{{ __('Pick one to continue to templates.') }}</p>
                            <ul class="mt-3 flex flex-wrap gap-2">
                                @foreach ($examples as $example)
                                    <li>
                                        <button
                                            type="button"
                                            wire:click="selectSiteTypeExample({{ json_encode($example) }})"
                                            wire:loading.attr="disabled"
                                            wire:target="selectSiteTypeExample"
                                            class="rounded-full border px-3.5 py-1.5 text-sm font-medium transition hover:-translate-y-px hover:shadow-sm"
                                            style="border-color: var(--theme-border-color); background-color: var(--theme-button-soft-bg); color: var(--theme-button-soft-text);"
                                        >
                                            {{ $example }}
                                        </button>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>

                    <div class="mt-4 flex justify-start border-t pt-4" style="border-color: rgba(var(--theme-border-color-rgb), 0.55);">
                        <button
                            type="button"
                            wire:click="backToMethodStep"
                            class="text-sm font-medium transition hover:opacity-80"
                            style="color: var(--theme-muted-text-color);"
                        >
                            <i class="fa-solid fa-arrow-left mr-1 text-xs"></i>
                            {{ __('Back to method') }}
                        </button>
                    </div>
                @elseif ($buildPath === 'ai' && in_array($step, [$aiStepSiteName, $aiStepLogo, $aiStepDescribe, $aiStepPages], true))
                    @if ($step === $aiStepSiteName)
                        <form wire:submit="continueFromSiteName" class="mt-5 space-y-4">
                            <x-ui.input
                                wire:model="wizardSiteName"
                                :label="__('Site name')"
                                :help="__('Shown in the header, footer and browser tab.')"
                                placeholder="{{ __('e.g. Cleaning Service') }}"
                                maxlength="24"
                                autocomplete="organization"
                            />
                            @error('wizardSiteName')
                                <p class="text-sm font-medium" style="color: var(--theme-danger-color);">{{ $message }}</p>
                            @enderror
                            @include('appwebsitebuilder::partials.create-website-wizard-footer', [
                                'backAction' => 'backToMethodStep',
                                'nextType' => 'submit',
                                'nextTarget' => 'continueFromSiteName',
                            ])
                        </form>
                    @elseif ($step === $aiStepLogo)
                        @include('appwebsitebuilder::partials.create-website-wizard-logo-step', [
                            'siteLogoUrl' => $siteLogoUrl,
                            'logoPrompt' => $logoPrompt,
                            'aiImagesEnabled' => $aiImagesEnabled,
                            'isSuggestingLogoPrompt' => $isSuggestingLogoPrompt,
                            'isGeneratingLogo' => $isGeneratingLogo,
                        ])
                    @elseif ($step === $aiStepDescribe)
                        <form
                            wire:submit="continueFromDescribe"
                            class="mt-5 space-y-4"
                            wire:loading.class="pointer-events-none opacity-80"
                            wire:target="continueFromDescribe"
                        >
                            <div class="space-y-3">
                                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                    <x-ui.label for="website-ai-prompt" class="mb-0 text-sm font-semibold">{{ __('Your prompt') }}</x-ui.label>
                                    <x-ui.button type="button" variant="outline" class="h-9 shrink-0" wire:click="suggestPromptWithAi" wire:loading.attr="disabled" wire:target="suggestPromptWithAi" :disabled="$isSuggestingPrompt">
                                        <span wire:loading.remove wire:target="suggestPromptWithAi"><i class="fa-solid fa-wand-magic-sparkles mr-1"></i>{{ __('AI prompt') }}</span>
                                        <span wire:loading wire:target="suggestPromptWithAi">{{ __('AI prompt…') }}</span>
                                    </x-ui.button>
                                </div>
                                @error('suggestPrompt')
                                    <x-ui.alert variant="warning" :description="$message" inline />
                                @enderror
                                <textarea
                                    id="website-ai-prompt"
                                    wire:model="userPrompt"
                                    rows="8"
                                    maxlength="4000"
                                    placeholder="{{ __('e.g. Local cleaning company. Professional tone. Pages: home, contact. CTA: Get a quote.') }}"
                                    class="wizard-step-textarea min-h-[11rem]"
                                ></textarea>
                                @error('userPrompt')
                                    <p class="text-sm font-medium" style="color: var(--theme-danger-color);">{{ $message }}</p>
                                @enderror
                                @error('structureDetect')
                                    <x-ui.alert variant="warning" :description="$message" inline />
                                @enderror
                            </div>
                            @include('appwebsitebuilder::partials.create-website-wizard-footer', [
                                'backAction' => 'backToLogoStep',
                                'nextType' => 'submit',
                                'nextTarget' => 'continueFromDescribe',
                                'nextLoading' => true,
                                'nextLoadingLabel' => __('Detecting pages…'),
                                'nextDisabled' => $isDetectingStructure,
                            ])
                        </form>
                    @elseif ($step === $aiStepPages)
                        @include('appwebsitebuilder::partials.create-website-structure-review')
                        @error('generate')
                            <x-ui.alert class="mt-4" variant="danger" :description="$message" inline />
                        @enderror
                        @php
                            $structurePages = is_array($wizardStructurePlan['pages'] ?? null) ? $wizardStructurePlan['pages'] : [];
                            $canGenerateStructure = $structurePages !== [];
                        @endphp
                        <form
                            data-website-generate-form
                            wire:submit="generateFromUserPrompt"
                            class="mt-2"
                            wire:loading.class="pointer-events-none opacity-70"
                            wire:target="generateFromUserPrompt"
                            x-on:submit="$el.setAttribute('data-generating', 'true'); $dispatch('website-gen-progress-start')"
                        >
                            <div class="wizard-footer mt-6 flex flex-col gap-3 border-t pt-5 sm:flex-row sm:items-center sm:justify-between" style="border-color: rgba(var(--theme-border-color-rgb), 0.55);">
                                <x-ui.button type="button" variant="outline" wire:click="backToDescribeStep" class="h-11 min-w-[7.5rem] justify-center" :disabled="$isGenerating">
                                    <i class="fa-solid fa-arrow-left mr-2 text-xs"></i>{{ __('Back') }}
                                </x-ui.button>
                                <x-ui.button
                                    type="submit"
                                    class="h-11 min-w-[10rem] justify-center"
                                    wire:loading.attr="disabled"
                                    wire:target="generateFromUserPrompt"
                                    :disabled="$isGenerating || ! $canGenerateStructure"
                                >
                                    <span wire:loading.remove wire:target="generateFromUserPrompt"><i class="fa-solid fa-wand-magic-sparkles mr-2 text-xs"></i>{{ __('Generate website') }}</span>
                                    <span wire:loading wire:target="generateFromUserPrompt">{{ __('Generating…') }}</span>
                                </x-ui.button>
                            </div>
                        </form>
                    @endif
                @endif
            </x-ui.card>
        </div>
    @endif

    <style>
        .website-create-wizard > .pb-2 {
            padding-bottom: 0;
        }

        .wizard-method-option {
            border-color: var(--theme-border-color);
            background: var(--theme-surface-overlay);
            border-width: 1px;
            transition:
                transform 0.2s ease,
                box-shadow 0.15s ease,
                border-color 0.12s ease,
                background 0.12s ease;
        }

        .wizard-method-option:hover:not(:disabled) {
            transform: translateY(-2px);
            border-color: rgba(var(--theme-accent-rgb), 0.45);
            background: color-mix(in srgb, var(--theme-accent) 8%, var(--theme-surface-overlay));
            box-shadow: 0 4px 12px -6px rgba(var(--theme-accent-rgb), 0.25);
        }

        .wizard-method-option:active:not(:disabled) {
            transform: translateY(0);
            box-shadow: 0 2px 8px -4px rgba(var(--theme-accent-rgb), 0.2);
        }

        .wizard-method-option--selected {
            border-color: rgba(var(--theme-accent-rgb), 0.65) !important;
            border-width: 2px;
            background: color-mix(in srgb, var(--theme-accent) 6%, var(--theme-surface-overlay));
            box-shadow: 0 6px 20px -10px rgba(var(--theme-accent-rgb), 0.35);
        }

        .wizard-main-card {
            box-shadow: 0 12px 40px -24px rgba(var(--theme-border-color-rgb), 0.45);
        }

        .wizard-logo-tabs {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.75rem;
        }

        .wizard-logo-tab {
            display: inline-flex;
            min-height: 3rem;
            width: 100%;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            border-radius: var(--theme-input-radius, 0.75rem);
            border: 1px solid rgba(var(--theme-border-color-rgb), 0.72);
            padding: 0.65rem 0.85rem;
            font-size: 0.8125rem;
            font-weight: 600;
            line-height: 1.2;
            color: var(--theme-header-text-color);
            background: rgba(var(--theme-border-color-rgb), 0.1);
            cursor: pointer;
            transition:
                background 0.15s ease,
                border-color 0.15s ease,
                color 0.15s ease,
                box-shadow 0.15s ease;
        }

        .wizard-logo-tab:hover:not(.wizard-logo-tab--active) {
            border-color: rgba(var(--theme-accent-rgb), 0.35);
            background: rgba(var(--theme-border-color-rgb), 0.16);
        }

        .wizard-logo-tab--active {
            border-color: var(--theme-accent);
            background: var(--theme-accent);
            color: #fff;
            box-shadow: 0 14px 28px -18px rgba(var(--theme-accent-rgb), 0.55);
        }

        .wizard-logo-field-label {
            margin: 0;
            font-size: 0.875rem;
            font-weight: 600;
            line-height: 1.25;
            color: var(--theme-header-text-color);
        }

        .wizard-logo-prompt-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
        }

        .wizard-logo-dropzone {
            display: flex;
            min-height: 220px;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            border-radius: var(--theme-input-radius, 0.75rem);
            border: 1px dashed rgba(var(--theme-border-color-rgb), 0.78);
            background: rgba(var(--theme-border-color-rgb), 0.08);
            padding: 1.5rem 1.25rem 1.25rem;
            text-align: center;
        }

        .wizard-logo-dropzone-picker {
            width: 100%;
            max-width: 20rem;
            margin-top: 1.25rem;
        }

        .wizard-logo-dropzone-icon {
            display: inline-flex;
            height: 3.5rem;
            width: 3.5rem;
            align-items: center;
            justify-content: center;
            border-radius: 1rem;
            border: 1px solid rgba(var(--theme-border-color-rgb), 0.62);
            background: color-mix(in srgb, var(--theme-surface-overlay) 92%, transparent);
            color: var(--theme-muted-text-color);
            font-size: 1.125rem;
            margin-bottom: 0.75rem;
        }

        .wizard-logo-dropzone-title {
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--theme-header-text-color);
        }

        .wizard-logo-dropzone-help {
            margin-top: 0.35rem;
            max-width: 18rem;
            font-size: 0.75rem;
            line-height: 1.45;
            color: var(--theme-muted-text-color);
        }

        .wizard-logo-prompt-input {
            min-height: 220px;
            height: 220px;
            resize: none;
        }

        .wizard-skip-link {
            appearance: none;
            border: 0;
            background: transparent;
            box-shadow: none;
            padding: 0.5rem 0.75rem;
            font-size: 0.875rem;
            font-weight: 600;
            line-height: 1.25;
            cursor: pointer;
            color: var(--theme-link-color);
            transition: opacity 0.15s ease;
        }

        .wizard-skip-link:hover {
            opacity: 0.88;
        }

        .wizard-skip-link:disabled {
            cursor: not-allowed;
            opacity: 0.5;
        }

        .wizard-step-textarea {
            width: 100%;
            border-radius: var(--theme-input-radius, 0.75rem);
            border: 1px solid var(--theme-border-color);
            background-color: var(--theme-input-surface);
            color: var(--theme-input-text);
            padding: 0.875rem 1rem;
            font-size: 0.875rem;
            line-height: 1.6;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            outline: none;
        }

        .wizard-step-textarea:focus {
            border-color: var(--theme-accent);
            box-shadow: 0 0 0 4px rgba(var(--theme-accent-rgb), 0.1);
        }

        .wizard-logo-split {
            display: grid;
            align-items: start;
            gap: 1.25rem;
            grid-template-columns: minmax(0, 1fr) 220px;
        }

        .wizard-logo-aside {
            display: flex;
            width: 220px;
            max-width: 100%;
            flex-direction: column;
            gap: 0.75rem;
            justify-self: end;
        }

        .wizard-logo-preview {
            width: 220px;
            height: 220px;
            max-width: 100%;
            flex-shrink: 0;
        }

        .wizard-logo-aside-action {
            width: 100%;
        }

        .wizard-logo-aside--preview-only {
            gap: 0;
        }

        .wizard-logo-upload-panel .wizard-logo-file-picker button[type='button'] {
            min-height: 2.75rem;
            width: 100%;
            justify-content: center;
            gap: 0.5rem;
            font-size: 0.875rem;
            font-weight: 600;
            border-radius: var(--theme-button-radius, 0.75rem);
            border: 1px solid var(--theme-accent);
            background: var(--theme-accent);
            color: #fff;
            box-shadow: 0 14px 28px -18px rgba(var(--theme-accent-rgb), 0.35);
        }

        .wizard-logo-upload-panel .wizard-logo-file-picker button[type='button']:hover {
            opacity: 0.95;
        }

        @media (max-width: 519px) {
            .wizard-logo-split {
                grid-template-columns: minmax(0, 1fr);
            }

            .wizard-logo-aside {
                justify-self: center;
                margin-inline: auto;
            }
        }

        .wizard-logo-file-picker > div > div > .flex.items-stretch {
            flex-direction: column;
            gap: 0.75rem;
            overflow: visible;
            border: 0;
            background: transparent;
            box-shadow: none;
        }

        .wizard-logo-file-picker input[type='text'] {
            display: none;
        }

        .wizard-logo-file-picker button[type='button'] {
            width: 100%;
            min-height: 2.75rem;
            justify-content: center;
            border-radius: var(--theme-button-radius, 0.75rem);
            border: 1px solid rgba(var(--theme-border-color-rgb), 0.72);
            background: color-mix(in srgb, var(--theme-surface-overlay) 88%, transparent);
            color: var(--theme-header-text-color);
            font-weight: 600;
            font-size: 0.875rem;
        }

        .wizard-logo-file-picker button[type='button']:hover {
            border-color: rgba(var(--theme-accent-rgb), 0.45);
        }
    </style>

    @include('appwebsitebuilder::partials.template-card-preview-script')
</div>
