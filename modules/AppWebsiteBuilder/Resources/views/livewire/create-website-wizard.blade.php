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
            $step === 3 && $buildPath === 'template' => __('Choose a template'),
            $step === $aiStepSiteName && $buildPath === 'ai' => __('Site name'),
            $step === $aiStepLogo && $buildPath === 'ai' => __('Site logo'),
            $step === $aiStepDescribe && $buildPath === 'ai' => __('Describe your site'),
            $step === $aiStepPages && $buildPath === 'ai' => __('Ready to generate?'),
            default => __('Add new website'),
        }"
        :description="match (true) {
            $step === 1 => __('Start with AI and your own prompt, or pick a designer template.'),
            $step === 2 && $buildPath === 'template' => __('Enter your business or site type. We will tailor templates to match.'),
            $step === 3 && $buildPath === 'template' => __('Pick a layout. We will fill it with copy for your business type.'),
            $step === $aiStepSiteName && $buildPath === 'ai' => __('This name appears in the header, footer, and browser tab.'),
            $step === $aiStepLogo && $buildPath === 'ai' => __('Generate a logo with AI or upload your own. You can skip and add one later.'),
            $step === $aiStepDescribe && $buildPath === 'ai' => __('Tell AI about your business. Use AI prompt to expand a short idea.'),
            $step === $aiStepPages && $buildPath === 'ai' => __('Check the details below. Everything looks good? Hit generate.'),
            default => '',
        }"
    />

    @if ($step === 3 && $buildPath === 'template')
        <div class="relative w-full min-w-0">
            <div class="mb-3 flex flex-wrap items-center justify-end gap-3">
                <button
                    type="button"
                    wire:click="backToTypeStep"
                    class="text-sm font-medium transition hover:opacity-80"
                    style="color: var(--theme-muted-text-color);"
                    @disabled($isCreatingFromTemplate)
                >
                    <i class="fa-solid fa-arrow-left mr-1 text-xs"></i>
                    {{ __('Back to website type') }}
                </button>
            </div>

            <x-ui.card padding="none" class="w-full p-4 sm:p-5 lg:p-6">
                @include('appwebsitebuilder::partials.create-website-progress', ['step' => $step, 'buildPath' => $buildPath])

                @if ($siteType !== '')
                    <div class="mt-2 space-y-1">
                        <p class="text-sm" style="color: var(--theme-muted-text-color);">
                            {{ __('Creating:') }}
                            <span class="font-semibold" style="color: var(--theme-header-text-color);">{{ $siteType }}</span>
                        </p>
                        @if ($templates !== [])
                            <p class="text-xs" style="color: var(--theme-muted-text-color);">
                                {{ __('Templates below are chosen for this website type.') }}
                            </p>
                        @endif
                    </div>
                @endif

                @error('generate')
                    <x-ui.alert class="mt-4" variant="danger" :description="$message" inline />
                @enderror

                @if ($isCreatingFromTemplate)
                    <x-ui.alert
                        class="mt-4"
                        variant="info"
                        :description="__('Building your website from the template…')"
                        inline
                    />
                @endif

                @if ($templates === [])
                    <x-ui.alert
                        class="mt-6"
                        variant="warning"
                        :description="__('Templates not available. Pick an example below.')"
                        inline
                    />
                @else
                <div
                    class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3"
                    wire:key="wizard-template-grid-{{ md5($siteType) }}"
                    x-data
                    x-init="$nextTick(() => requestAnimationFrame(() => window.TemplateCardPreview?.scheduleBoot?.(true)))"
                >
                    @foreach ($templates as $template)
                        @php
                            $cardEmbedUrl = route('portal.agents.website.templates.card-preview', [
                                'templateId' => $template['id'],
                                'card' => 1,
                                'type' => $siteType,
                            ]);
                        @endphp
                        <article
                            wire:key="wizard-template-{{ $template['id'] }}"
                            class="flex h-full flex-col overflow-hidden rounded-[var(--theme-card-radius,0.875rem)] border shadow-sm transition hover:-translate-y-px hover:shadow-md"
                            style="border-color: var(--theme-border-color); background: var(--theme-surface-overlay);"
                        >
                            <div
                                class="relative h-[min(70vh,720px)] w-full shrink-0 overflow-hidden border-b sm:h-[min(62vh,680px)] lg:h-[min(58vh,640px)]"
                                style="border-color: var(--theme-border-color); background: rgba(var(--theme-border-color-rgb), 0.08);"
                                data-tc-fit="page"
                            >
                                @include('appwebsitebuilder::partials.template-card-embed-preview', [
                                    'embedUrl' => $cardEmbedUrl,
                                    'priority' => true,
                                    'class' => 'absolute inset-0 h-full w-full',
                                ])
                            </div>
                            <div class="flex flex-1 flex-col gap-2.5 p-3.5 sm:p-4">
                                <p class="font-semibold" style="color: var(--theme-header-text-color);">{{ $template['name'] }}</p>
                                <p class="text-sm leading-relaxed" style="color: var(--theme-muted-text-color);">{{ $template['description'] }}</p>
                                @php
                                    $selectTemplateTarget = 'selectTemplate('.json_encode($template['id']).')';
                                @endphp
                                <x-ui.button
                                    type="button"
                                    class="mt-auto w-full justify-center sm:w-fit"
                                    wire:click="selectTemplate({{ json_encode($template['id']) }})"
                                    wire:loading.attr="disabled"
                                    wire:target="{{ $selectTemplateTarget }}"
                                    :disabled="$isCreatingFromTemplate && $creatingTemplateId !== $template['id']"
                                >
                                    <span wire:loading.remove wire:target="{{ $selectTemplateTarget }}">{{ __('Use this template') }}</span>
                                    <span wire:loading wire:target="{{ $selectTemplateTarget }}">{{ __('Creating…') }}</span>
                                </x-ui.button>
                            </div>
                        </article>
                    @endforeach
                </div>
                @endif
            </x-ui.card>
        </div>
    @else
        <div class="mx-auto w-full max-w-3xl">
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
                    <form
                        wire:submit="continueFromType"
                        class="mt-4 space-y-4"
                        wire:loading.class="pointer-events-none"
                        wire:target="continueFromType"
                    >
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                            <div class="min-w-0 flex-1">
                                <x-ui.input
                                    wire:model="siteType"
                                    wire:loading.attr="readonly"
                                    wire:target="continueFromType"
                                    :label="__('Website type')"
                                    placeholder="{{ __('e.g. E-commerce Store') }}"
                                    autocomplete="off"
                                />
                            </div>
                            <x-ui.button
                                type="submit"
                                class="h-11 shrink-0 justify-center px-8 sm:min-w-[8.5rem]"
                                wire:loading.attr="disabled"
                                wire:target="continueFromType"
                            >
                                <span wire:loading.remove wire:target="continueFromType">{{ __('Continue') }}</span>
                                <span wire:loading wire:target="continueFromType">{{ __('Checking…') }}</span>
                            </x-ui.button>
                        </div>
                        @error('siteType')
                            <x-ui.alert variant="warning" :description="$message" inline />
                        @enderror

                        <div>
                            <p class="text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ __('Examples') }}</p>
                            <p class="mt-1 text-xs" style="color: var(--theme-muted-text-color);">{{ __('Pick one to fill the field above.') }}</p>
                            <ul class="mt-3 flex flex-wrap gap-2">
                                @foreach ($examples as $example)
                                    <li>
                                        <button
                                            type="button"
                                            wire:click="$set('siteType', {{ json_encode($example) }})"
                                            class="rounded-full border px-3.5 py-1.5 text-sm font-medium transition hover:-translate-y-px hover:shadow-sm"
                                            style="border-color: var(--theme-border-color); background-color: var(--theme-button-soft-bg); color: var(--theme-button-soft-text);"
                                        >
                                            {{ $example }}
                                        </button>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </form>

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
                        <form wire:submit="continueFromSiteName" class="mt-4 space-y-4">
                            <x-ui.input
                                wire:model="wizardSiteName"
                                :label="__('Site name')"
                                placeholder="{{ __('e.g. Cleaning Service') }}"
                                maxlength="24"
                                autocomplete="organization"
                            />
                            @error('wizardSiteName')
                                <p class="text-sm font-medium" style="color: var(--theme-danger-color);">{{ $message }}</p>
                            @enderror
                            <div class="flex flex-col gap-3 border-t pt-4 sm:flex-row sm:items-center sm:justify-between" style="border-color: rgba(var(--theme-border-color-rgb), 0.55);">
                                <button type="button" wire:click="backToMethodStep" class="text-sm font-medium" style="color: var(--theme-muted-text-color);">
                                    <i class="fa-solid fa-arrow-left mr-1 text-xs"></i>{{ __('Back') }}
                                </button>
                                <x-ui.button type="submit" class="h-11 min-w-[8rem] justify-center" wire:loading.attr="disabled" wire:target="continueFromSiteName">{{ __('Next') }}</x-ui.button>
                            </div>
                        </form>
                    @elseif ($step === $aiStepLogo)
                        <div class="mt-4 space-y-4">
                            <x-appwebsitebuilder::website-editor-image
                                wire:model.live="siteLogoUrl"
                                :label="__('Upload logo')"
                                :preview-url="$siteLogoUrl"
                                :help="__('Optional. PNG or JPG from Files.')"
                            />
                            <div class="space-y-3 rounded-xl border p-4" style="border-color: var(--theme-border-color);">
                                <p class="text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ __('Or generate with AI') }}</p>
                                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                    <x-ui.label for="website-logo-prompt" class="mb-0">{{ __('Logo prompt') }}</x-ui.label>
                                    <x-ui.button
                                        type="button"
                                        variant="outline"
                                        class="h-9 shrink-0"
                                        wire:click="suggestLogoPromptWithAi"
                                        wire:loading.attr="disabled"
                                        wire:target="suggestLogoPromptWithAi"
                                        :disabled="$isSuggestingLogoPrompt"
                                    >
                                        <span wire:loading.remove wire:target="suggestLogoPromptWithAi"><i class="fa-solid fa-wand-magic-sparkles mr-1"></i>{{ __('AI prompt') }}</span>
                                        <span wire:loading wire:target="suggestLogoPromptWithAi">{{ __('AI prompt…') }}</span>
                                    </x-ui.button>
                                </div>
                                @error('suggestLogoPrompt')
                                    <x-ui.alert variant="warning" :description="$message" inline />
                                @enderror
                                <textarea
                                    id="website-logo-prompt"
                                    wire:model="logoPrompt"
                                    rows="3"
                                    placeholder="{{ __('e.g. Minimal cleaning emblem, blue tones, sparkle motif, no text') }}"
                                    class="flex min-h-[5.5rem] w-full border px-4 py-3 text-sm leading-6 shadow-sm outline-none focus:ring-4 focus:ring-[color:rgba(var(--theme-accent-rgb),0.10)]"
                                    style="border-radius: var(--theme-input-radius, 0.75rem); border-color: var(--theme-border-color); background-color: var(--theme-input-surface); color: var(--theme-input-text);"
                                ></textarea>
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
                                <x-ui.button
                                    type="button"
                                    variant="outline"
                                    wire:click="generateWizardLogo"
                                    wire:loading.attr="disabled"
                                    wire:target="generateWizardLogo"
                                    :disabled="$isGeneratingLogo || ! ($aiImagesEnabled ?? false)"
                                >
                                    <span wire:loading.remove wire:target="generateWizardLogo">{{ __('Generate logo') }}</span>
                                    <span wire:loading wire:target="generateWizardLogo">{{ __('Generating…') }}</span>
                                </x-ui.button>
                            </div>
                            <div class="flex flex-col gap-3 border-t pt-4 sm:flex-row sm:items-center sm:justify-between" style="border-color: rgba(var(--theme-border-color-rgb), 0.55);">
                                <button type="button" wire:click="backToSiteNameStep" class="text-sm font-medium" style="color: var(--theme-muted-text-color);">
                                    <i class="fa-solid fa-arrow-left mr-1 text-xs"></i>{{ __('Back') }}
                                </button>
                                <x-ui.button type="button" wire:click="continueFromLogo" wire:loading.attr="disabled" wire:target="continueFromLogo" class="h-11 min-w-[8rem] justify-center">{{ __('Next') }}</x-ui.button>
                            </div>
                        </div>
                    @elseif ($step === $aiStepDescribe)
                        <form
                            wire:submit="continueFromDescribe"
                            class="mt-4 space-y-4"
                            wire:loading.class="pointer-events-none opacity-80"
                            wire:target="continueFromDescribe"
                        >
                            <div class="space-y-2.5">
                                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                    <x-ui.label for="website-ai-prompt" class="mb-0">{{ __('Your prompt') }}</x-ui.label>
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
                                    placeholder="{{ __('e.g. Local cleaning company. Professional tone. Pages: home, contact. CTA: Get a quote.') }}"
                                    class="flex min-h-[11rem] w-full border px-4 py-3.5 text-sm leading-6 shadow-sm outline-none focus:ring-4 focus:ring-[color:rgba(var(--theme-accent-rgb),0.10)]"
                                    style="border-radius: var(--theme-input-radius, 0.75rem); border-color: var(--theme-border-color); background-color: var(--theme-input-surface); color: var(--theme-input-text);"
                                ></textarea>
                                @error('userPrompt')
                                    <p class="text-sm font-medium" style="color: var(--theme-danger-color);">{{ $message }}</p>
                                @enderror
                                @error('structureDetect')
                                    <x-ui.alert variant="warning" :description="$message" inline />
                                @enderror
                            </div>
                            <div class="flex flex-col gap-3 border-t pt-4 sm:flex-row sm:items-center sm:justify-between" style="border-color: rgba(var(--theme-border-color-rgb), 0.55);">
                                <button type="button" wire:click="backToLogoStep" class="text-sm font-medium" style="color: var(--theme-muted-text-color);" wire:loading.attr="disabled" wire:target="continueFromDescribe">
                                    <i class="fa-solid fa-arrow-left mr-1 text-xs"></i>{{ __('Back') }}
                                </button>
                                <x-ui.button type="submit" class="h-11 min-w-[10rem] justify-center" wire:loading.attr="disabled" wire:target="continueFromDescribe" :disabled="$isDetectingStructure">
                                    <span wire:loading.remove wire:target="continueFromDescribe">{{ __('Next') }}</span>
                                    <span wire:loading wire:target="continueFromDescribe">{{ __('Detecting pages…') }}</span>
                                </x-ui.button>
                            </div>
                        </form>
                    @elseif ($step === $aiStepPages)
                        @include('appwebsitebuilder::partials.create-website-structure-review')
                        @error('generate')
                            <x-ui.alert class="mt-4" variant="danger" :description="$message" inline />
                        @enderror
                        <div class="mt-4 flex flex-col gap-3 border-t pt-4 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between" style="border-color: rgba(var(--theme-border-color-rgb), 0.55);">
                            <button type="button" wire:click="backToDescribeStep" class="text-sm font-medium" style="color: var(--theme-muted-text-color);" @disabled($isGenerating)>
                                <i class="fa-solid fa-arrow-left mr-1 text-xs"></i>{{ __('Back') }}
                            </button>
                            @php
                                $structurePages = is_array($wizardStructurePlan['pages'] ?? null) ? $wizardStructurePlan['pages'] : [];
                                $canGenerateStructure = $structurePages !== [];
                            @endphp
                            <form
                                data-website-generate-form
                                wire:submit="generateFromUserPrompt"
                                class="contents"
                                wire:loading.class="pointer-events-none opacity-70"
                                wire:target="generateFromUserPrompt"
                                x-on:submit="$el.setAttribute('data-generating', 'true'); $dispatch('website-gen-progress-start')"
                            >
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
                            </form>
                        </div>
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
    </style>

    @include('appwebsitebuilder::partials.template-card-preview-script')
</div>
