@props([
    'templates',
    'siteType',
    'isCreatingFromTemplate' => false,
    'creatingTemplateId' => null,
    'showChangeType' => true,
])

@php
    use Modules\AppWebsiteBuilder\Support\WebsiteTemplates;

    $templateCount = count($templates ?? []);
    $featureTags = WebsiteTemplates::featureTagsForSiteType((string) $siteType);
@endphp

<div
    class="mt-2 space-y-5"
    x-data="{
        previewOpen: false,
        openPreview(id) {
            this.previewOpen = true;
            $wire.openTemplatePreview(id).then(() => $wire.loadPreviewTemplateContent());
        },
        closePreview() {
            this.previewOpen = false;
            $wire.closeTemplatePreview();
        },
    }"
>
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0 space-y-1">
            <h2 class="text-lg font-semibold tracking-[-0.02em] sm:text-xl" style="color: var(--theme-header-text-color);">
                {{ __('Templates for') }}
                <span style="color: var(--theme-accent);">{{ $siteType }}</span>
            </h2>
            @if ($templateCount > 0)
                <p class="text-sm leading-relaxed" style="color: var(--theme-muted-text-color);">
                    {{ __('Hover a card to scroll the preview. We fill it with copy for your business type.') }}
                </p>
            @endif
        </div>
        @if ($showChangeType)
            <button
                type="button"
                wire:click="backToTypeStep"
                class="shrink-0 text-sm font-semibold transition hover:opacity-80"
                style="color: var(--theme-accent);"
                @disabled($isCreatingFromTemplate)
            >
                {{ __('Change type') }}
            </button>
        @endif
    </div>

    @error('generate')
        <x-ui.alert variant="danger" :description="$message" inline />
    @enderror

    @if ($isCreatingFromTemplate)
        <x-ui.alert
            variant="info"
            :description="__('Building your website from the template…')"
            inline
        />
    @endif

    @if ($templateCount === 0)
        <x-ui.alert
            variant="warning"
            :description="__('Templates not available for this type. Pick one of the examples on the previous step.')"
            inline
        />
    @else
        <div
            class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3"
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
                    $selectTemplateTarget = 'selectTemplate('.json_encode($template['id']).')';
                    $cardTags = WebsiteTemplates::featureTagsForSiteType((string) $siteType, (string) $template['id']);
                @endphp
                <article
                    wire:key="wizard-template-{{ $template['id'] }}-{{ md5($siteType) }}"
                    class="group flex h-full flex-col overflow-hidden rounded-[var(--theme-card-radius,0.875rem)] border shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"
                    style="border-color: rgba(var(--theme-border-color-rgb), 0.72); background: var(--theme-surface-overlay);"
                >
                    <div
                        class="wizard-template-card-preview relative h-[16.5rem] w-full shrink-0 overflow-hidden sm:h-[17.5rem]"
                        style="background: rgba(var(--theme-border-color-rgb), 0.1);"
                        data-tc-fit="page"
                    >
                        @include('appwebsitebuilder::partials.template-card-embed-preview', [
                            'embedUrl' => $cardEmbedUrl,
                            'priority' => $loop->index < 3,
                            'class' => 'absolute inset-0 h-full w-full',
                        ])
                    </div>
                    <div class="flex flex-1 flex-col gap-3 p-4 sm:p-5">
                        <div>
                            <h3 class="text-base font-bold leading-snug" style="color: var(--theme-header-text-color);">
                                {{ $template['name'] }}
                            </h3>
                            <ul class="mt-2.5 flex flex-wrap gap-1.5">
                                @foreach (array_slice($cardTags, 0, 3) as $tag)
                                    <li>
                                        <span
                                            class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold"
                                            style="border-color: rgba(var(--theme-border-color-rgb), 0.65); color: var(--theme-muted-text-color); background: color-mix(in srgb, var(--theme-surface-base) 88%, transparent);"
                                        >{{ $tag }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                        <p class="text-sm leading-relaxed" style="color: var(--theme-muted-text-color);">
                            {{ $template['description'] }}
                        </p>
                        <div class="mt-auto flex flex-wrap items-center gap-2 pt-1">
                            <button
                                type="button"
                                x-on:click="openPreview(@js($template['id']))"
                                class="inline-flex h-10 cursor-pointer items-center justify-center rounded-[var(--theme-button-radius,0.75rem)] border px-4 text-sm font-semibold shadow-sm transition hover:-translate-y-px"
                                style="border-color: var(--theme-border-color); color: var(--theme-header-text-color); background: var(--theme-button-soft-bg);"
                            >
                                {{ __('Preview') }}
                            </button>
                            <x-ui.button
                                type="button"
                                class="min-w-[10.5rem] flex-1 justify-center sm:flex-none"
                                wire:click="selectTemplate({{ json_encode($template['id']) }})"
                                wire:loading.attr="disabled"
                                wire:target="{{ $selectTemplateTarget }}"
                                :disabled="$isCreatingFromTemplate && $creatingTemplateId !== $template['id']"
                            >
                                <span wire:loading.remove wire:target="{{ $selectTemplateTarget }}">{{ __('Use this template') }}</span>
                                <span wire:loading wire:target="{{ $selectTemplateTarget }}">{{ __('Creating…') }}</span>
                            </x-ui.button>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    @include('appwebsitebuilder::partials.website-template-preview-modal', [
        'previewTemplateName' => $previewTemplateName ?? '',
        'previewContentReady' => $previewContentReady ?? false,
        'previewTemplateContent' => $previewTemplateContent ?? [],
        'previewSite' => (object) ['name' => $siteType],
        'useTemplateWireTarget' => 'usePreviewedTemplate,selectTemplate',
        'errorKey' => 'generate',
        'previewShellKey' => 'wizard-template-preview-shell',
    ])
</div>