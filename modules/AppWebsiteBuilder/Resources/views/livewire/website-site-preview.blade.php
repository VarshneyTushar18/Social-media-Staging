<div
    @class([
        'flex min-h-0 flex-col',
        'min-h-[calc(100dvh-5rem)] py-4 sm:py-5' => $codeMode,
        'min-h-[70vh] py-6 sm:py-8' => ! $codeMode,
    ])
    x-data="{ device: @entangle('previewDevice').live }"
>
    @include('appwebsitebuilder::partials.website-builder-session-toasts')

    @include('appwebsitebuilder::partials.website-section-recovery-panel', [
        'showSectionRecovery' => $showSectionRecovery ?? false,
        'sectionManifest' => $sectionManifest ?? [],
        'sectionRecoveryCounts' => $sectionRecoveryCounts ?? [],
        'sectionGenerationStatus' => $sectionGenerationStatus ?? '',
    ])

    @if ($pollAiImages)
        <div
            wire:poll.4s="refreshAiImagesStatus"
            class="mx-auto mb-4 w-full max-w-[1400px] px-4 sm:px-6"
        >
            <div
                class="flex items-center gap-3 rounded-xl border px-4 py-3 text-sm"
                style="border-color: rgba(var(--theme-border-color-rgb), 0.65); background: var(--theme-surface-overlay); color: var(--theme-text-color);"
                role="status"
            >
                <i class="fa-solid fa-spinner fa-spin" style="color: var(--theme-accent);"></i>
                <span>{{ __('AI images are still generating. This preview will refresh automatically.') }}</span>
            </div>
        </div>
    @elseif ($aiImagesStatus === 'failed' && filled($aiImagesError))
        <div class="mx-auto mb-4 w-full max-w-[1400px] px-4 sm:px-6">
            <div
                class="flex flex-col gap-3 rounded-xl border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-700 dark:text-red-200 sm:flex-row sm:items-center sm:justify-between"
                role="alert"
            >
                <span>{{ __('AI image generation failed: :message', ['message' => $aiImagesError]) }}</span>
                @if (\Modules\AppWebsiteBuilder\Support\WebsitePromptImagePipeline::isAdminAiImagesEnabled())
                    <x-ui.button type="button" size="sm" variant="secondary" wire:click="retryAiImages" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="retryAiImages">{{ __('Retry AI images') }}</span>
                        <span wire:loading wire:target="retryAiImages">{{ __('Retrying…') }}</span>
                    </x-ui.button>
                @endif
            </div>
        </div>
    @endif

    <div @class([
        'mx-auto w-full max-w-[1400px] px-4 sm:px-6',
        'flex min-h-0 flex-1 flex-col' => $codeMode,
    ])>
        <div @class([
            'grid grid-cols-1 items-center gap-4',
            'md:grid-cols-[1fr_auto_1fr]' => ! $codeMode,
            'md:grid-cols-[1fr_auto]' => $codeMode,
            'mb-3 shrink-0' => $codeMode,
            'mb-5' => ! $codeMode,
        ])>
            <div class="flex justify-start">
                <x-ui.button
                    href="{{ route('portal.agents.website.dashboard') }}"
                    variant="secondary"
                    size="sm"
                    wire:navigate
                >
                    <i class="fa-solid fa-arrow-left mr-2 text-[10px]"></i>
                    {{ __('Dashboard') }}
                </x-ui.button>
            </div>

            @unless ($codeMode)
                <div class="flex justify-center">
                    <div
                        class="inline-flex rounded-[var(--theme-input-radius,0.75rem)] border p-1 shadow-sm"
                        style="border-color: rgba(var(--theme-border-color-rgb), 0.65); background: var(--theme-surface-overlay);"
                        role="tablist"
                        aria-label="{{ __('Device preview') }}"
                    >
                        @foreach ([
                            ['id' => 'laptop', 'icon' => 'fa-laptop', 'label' => __('Laptop')],
                            ['id' => 'tablet', 'icon' => 'fa-tablet-screen-button', 'label' => __('Tablet')],
                            ['id' => 'mobile', 'icon' => 'fa-mobile-screen', 'label' => __('Mobile')],
                        ] as $deviceOption)
                            <button
                                type="button"
                                role="tab"
                                class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-xs font-semibold transition"
                                x-bind:aria-selected="device === @js($deviceOption['id'])"
                                x-on:click="device = @js($deviceOption['id'])"
                                x-bind:style="device === @js($deviceOption['id'])
                                    ? 'background-color: var(--theme-accent); color: #fff;'
                                    : 'color: var(--theme-header-text-color);'"
                            >
                                <i class="fa-solid {{ $deviceOption['icon'] }}"></i>
                                <span class="hidden sm:inline">{{ $deviceOption['label'] }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endunless

            <div @class([
                'flex justify-center md:justify-end md:justify-self-end',
                'md:col-start-2 md:col-span-2 md:justify-center' => $codeMode,
            ])>
                <div
                    class="inline-flex rounded-[var(--theme-input-radius,0.75rem)] border p-0.5 shadow-sm"
                    style="border-color: rgba(var(--theme-border-color-rgb), 0.65); background: var(--theme-surface-overlay);"
                    role="tablist"
                    aria-label="{{ __('Preview or code') }}"
                >
                    <button
                        type="button"
                        role="tab"
                        class="rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                        wire:click="setViewMode('preview')"
                        @style(! $codeMode ? 'background-color: var(--theme-accent); color: #fff;' : 'color: var(--theme-muted-text-color);')
                    >
                        {{ __('Preview') }}
                    </button>
                    <button
                        type="button"
                        role="tab"
                        class="rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                        wire:click="setViewMode('code')"
                        @style($codeMode ? 'background-color: var(--theme-accent); color: #fff;' : 'color: var(--theme-muted-text-color);')
                    >
                        <i class="fa-solid fa-code mr-1 text-[10px]"></i>
                        {{ __('Code') }}
                    </button>
                </div>
            </div>
        </div>

        <div @class([
            'gap-5',
            'flex min-h-0 flex-1 flex-col' => $codeMode,
            'grid lg:grid-cols-[minmax(0,1fr)_minmax(280px,380px)] lg:items-start' => ! $codeMode && $aiEditPanelOpen,
            'grid' => ! $codeMode && ! $aiEditPanelOpen,
        ])>
            @if ($codeMode)
                <x-ui.card
                    :padding="'none'"
                    tone="soft"
                    class="flex min-h-0 w-full min-w-0 flex-1 flex-col overflow-hidden p-4 sm:p-5"
                    x-data="{
                        downloadIndexHtml() {
                            const blob = new Blob([$refs.siteExportCode.value], { type: 'text/html;charset=utf-8' });
                            const link = document.createElement('a');
                            link.href = URL.createObjectURL(blob);
                            link.download = 'index.html';
                            link.click();
                            URL.revokeObjectURL(link.href);
                        },
                    }"
                >
                    <div class="mb-3 flex shrink-0 flex-wrap items-center justify-between gap-2 border-b pb-3" style="border-color: rgba(var(--theme-border-color-rgb), 0.55);">
                        @if (count($exportPageFiles ?? []) > 1)
                            <p class="text-xs" style="color: var(--theme-muted-text-color);">
                                {{ __('Multi-page site:') }}
                                {{ implode(', ', array_keys($exportPageFiles)) }}
                            </p>
                        @else
                            <span></span>
                        @endif
                        @if ($canExportHtml ?? false)
                            <x-ui.button
                                type="button"
                                size="sm"
                                class="shrink-0"
                                x-on:click="downloadIndexHtml()"
                            >
                                {{ __('Export index.html') }}
                            </x-ui.button>
                        @else
                            <x-ui.modal
                                width="sm"
                                open-event="website-export-upgrade-open"
                                close-event="website-export-upgrade-close"
                                :title="__('Upgrade to export')"
                                :description="__('Your plan does not include HTML download. Upgrade to export index.html and use it on your own hosting.')"
                            >
                                <x-slot:trigger>
                                    <x-ui.button type="button" size="sm" class="shrink-0">
                                        {{ __('Export index.html') }}
                                    </x-ui.button>
                                </x-slot:trigger>

                                <x-slot:footer>
                                    <div class="flex flex-wrap justify-end gap-2">
                                        <x-ui.button type="button" variant="outline" size="sm" x-on:click="$dispatch('website-export-upgrade-close')">
                                            {{ __('Not now') }}
                                        </x-ui.button>
                                        <x-ui.button :href="route('portal.packages')" size="sm" wire:navigate>
                                            {{ __('Upgrade plan') }}
                                        </x-ui.button>
                                    </div>
                                </x-slot:footer>
                            </x-ui.modal>
                        @endif
                    </div>
                    <textarea
                        x-ref="siteExportCode"
                        readonly
                        spellcheck="false"
                        tabindex="-1"
                        class="website-code-export website-code-export--protected blur-md block min-h-[12rem] w-full min-w-0 flex-1 resize-none overflow-auto rounded-lg border p-3 font-mono text-xs leading-relaxed outline-none select-none focus:ring-2 focus:ring-[color:var(--theme-accent)]"
                        aria-label="{{ __('Exported HTML source') }}"
                        x-on:copy.prevent
                        x-on:cut.prevent
                        x-on:contextmenu.prevent
                        x-on:keydown.ctrl.c.prevent
                        x-on:keydown.meta.c.prevent
                        x-on:keydown.ctrl.a.prevent
                        x-on:keydown.meta.a.prevent
                    >{{ $exportHtml }}</textarea>
                </x-ui.card>
            @else
            <x-ui.card @class([
                'overflow-hidden border-0 p-3 shadow-sm sm:p-4 min-w-0',
                'lg:min-h-[calc(75vh+4rem)]' => $aiEditPanelOpen,
            ]) style="background: rgba(var(--theme-border-color-rgb), 0.2);">
            <div class="flex justify-center">
                <div
                    class="w-full overflow-hidden p-3 shadow-lg transition-all duration-300 sm:p-4"
                    style="background: rgba(15, 23, 42, 0.92); border-radius: var(--theme-input-radius, 0.75rem);"
                    x-bind:class="{
                        'max-w-[1280px]': device === 'laptop',
                        'max-w-[768px]': device === 'tablet',
                        'max-w-[390px]': device === 'mobile',
                    }"
                    x-bind:style="device === 'mobile' ? 'border-radius: 1.75rem;' : 'border-radius: var(--theme-input-radius, 0.75rem);'"
                >
                    <div class="mb-2 flex items-center justify-between gap-2 px-1">
                        <div class="flex min-w-0 items-center gap-1.5">
                            <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-red-400" x-show="device === 'laptop'" x-cloak></span>
                            <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-amber-400" x-show="device === 'laptop'" x-cloak></span>
                            <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-emerald-400" x-show="device === 'laptop'" x-cloak></span>
                            <span class="truncate text-[10px] text-slate-400" x-bind:class="device === 'laptop' ? 'ml-2' : ''">
                                @if (filled(data_get($content, 'template_name')))
                                    {{ data_get($content, 'template_name') }} ·
                                @endif
                                {{ \Modules\AppWebsiteBuilder\Support\WebsiteLandingHeaderCopy::shortSiteName((string) data_get($content, 'site_name', $site->name)) }} — {{ __('preview') }}
                            </span>
                        </div>
                        <a
                            href="{{ route('portal.agents.website.sites.open', $site) }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md text-slate-400 transition hover:bg-white/10 hover:text-white"
                            title="{{ __('Open website in new tab') }}"
                            aria-label="{{ __('Open website in new tab') }}"
                        >
                            <i class="fa-solid fa-arrow-up-right-from-square text-[11px]"></i>
                        </a>
                    </div>

                    <div
                        class="preview-device-frame max-h-[75vh] overflow-y-auto overflow-x-hidden bg-white shadow-inner"
                        x-bind:class="device === 'mobile' ? 'rounded-[1.25rem]' : 'rounded-lg'"
                        x-bind:data-device="device"
                    >
                        @include('appwebsitebuilder::partials.landing-site', [
                            'site' => $site,
                            'content' => $content,
                            'currentPage' => \Modules\AppWebsiteBuilder\Support\WebsiteMultiPage::normalizeCurrentPage($previewPage ?? null, $content),
                            'navMode' => \Modules\AppWebsiteBuilder\Support\WebsiteMultiPage::NAV_MODE_PREVIEW_EMBED,
                        ])
                    </div>
                </div>
            </div>
        </x-ui.card>

            @if ($aiEditPanelOpen)
                @include('appwebsitebuilder::partials.website-ai-edit-panel')
            @endif
            @endif
        </div>
    </div>

    @if (! $codeMode && ! $aiEditPanelOpen)
        <button
            type="button"
            wire:click="openAiEditPanel"
            class="fixed bottom-6 right-6 z-[90] inline-flex items-center gap-2.5 rounded-full px-5 py-3 text-sm font-semibold text-white shadow-xl transition hover:brightness-110 active:scale-[0.98] sm:bottom-8 sm:right-8"
            style="background: var(--theme-accent); box-shadow: 0 14px 32px -10px rgba(var(--theme-accent-rgb), 0.65);"
        >
            <i class="fa-solid fa-wand-magic-sparkles text-base" aria-hidden="true"></i>
            {{ __('Edit with AI') }}
        </button>
    @endif

    @include('appwebsitebuilder::partials.landing.landing-preview-device-overrides')
    <style>
        .website-code-export {
            border-color: rgba(var(--theme-border-color-rgb), 0.65);
            background-color: var(--theme-surface-overlay);
            color: var(--theme-header-text-color);
        }

        .website-code-export--protected {
            user-select: none;
            -webkit-user-select: none;
            caret-color: transparent;
        }
        [x-cloak]{display:none!important}
    </style>
</div>
