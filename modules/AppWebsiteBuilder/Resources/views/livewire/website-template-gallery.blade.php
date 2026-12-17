<div
    class="space-y-6"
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
    @include('appwebsitebuilder::partials.website-builder-session-toasts')

    @php
        $projectName = $project?->name ?? __('Project');
    @endphp

    <x-ui.sub-header
        :eyebrow="$projectName.' / '.__('Website Builder')"
        :title="__('Templates')"
        :description="__('Pick a category to browse layouts, or search across templates.')"
    >
        <x-slot:actions>
            <x-ui.button href="{{ route('portal.agents.website.sites.create') }}" wire:navigate>
                <i class="fa-solid fa-plus mr-2 text-[11px]"></i>
                {{ __('Add new website') }}
            </x-ui.button>
        </x-slot:actions>
    </x-ui.sub-header>

    <x-ui.card class="p-6 sm:p-8">
        <div class="space-y-5">
            <div>
                <p class="text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ __('Category') }}</p>
                <ul class="mt-3 flex flex-wrap gap-2">
                    @foreach ($exampleFilters as $slug => $label)
                        @php
                            $isActiveCategory = $activeCategorySlug === $slug;
                        @endphp
                        <li wire:key="template-type-{{ $slug }}">
                            <button
                                type="button"
                                wire:click="filterCategory('{{ $slug }}')"
                                wire:loading.attr="disabled"
                                wire:target="filterCategory"
                                @class([
                                    'rounded-full border px-3.5 py-1.5 text-sm font-medium transition',
                                ])
                                @if ($isActiveCategory)
                                    style="border-color: var(--theme-accent); background-color: rgba(var(--theme-accent-rgb), 0.12); color: var(--theme-accent); box-shadow: 0 1px 2px rgba(0,0,0,.06);"
                                @else
                                    style="border-color: var(--theme-border-color); background-color: var(--theme-button-soft-bg); color: var(--theme-button-soft-text);"
                                @endif
                            >
                                {{ $label }}
                            </button>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                <div class="min-w-0 flex-1">
                    <x-ui.input
                        wire:model.live.debounce.200ms="searchQuery"
                        :label="__('Search templates')"
                        placeholder="{{ __('e.g. Pet, boutique, restaurant…') }}"
                        maxlength="120"
                        autocomplete="off"
                    />
                </div>
            </div>
        </div>
    </x-ui.card>

    @if ($awaitingCategory)
        <x-ui.empty
            icon="fa-solid fa-layer-group"
            :title="__('Choose a category')"
            :description="__('Select a category above to see templates for that type. You can also use search to find a layout by keyword.')"
        />
    @elseif ($templates === [])
        <x-ui.empty
            icon="fa-solid fa-layer-group"
            :title="__('No templates match')"
            :description="__('Try another category or adjust your search.')"
        />
    @else
        <div class="space-y-2">
            <p class="text-sm" style="color: var(--theme-muted-text-color);">
                {{ __(':count templates', ['count' => count($templates)]) }}
            </p>
            @error('useTemplate')
                <p class="text-sm font-medium" style="color: var(--theme-danger-color);">{{ $message }}</p>
            @enderror
        </div>

        @php
            $gallerySiteType = $activeCategorySlug !== '' && isset($exampleFilters[$activeCategorySlug])
                ? (string) $exampleFilters[$activeCategorySlug]
                : '';
        @endphp

        <div
            class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3"
            wire:key="template-gallery-grid-{{ $activeCategorySlug }}-{{ md5($searchQuery) }}"
            x-init="$nextTick(() => requestAnimationFrame(() => window.TemplateCardPreview?.scheduleBoot?.(false)))"
        >
            @foreach ($templates as $template)
                @php
                    $cardEmbedUrl = route('portal.agents.website.templates.card-preview', array_filter([
                        'templateId' => $template['id'],
                        'card' => 1,
                        'type' => $gallerySiteType !== '' ? $gallerySiteType : null,
                    ]));
                @endphp
                <article
                    wire:key="template-card-{{ $template['id'] }}"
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

                    <div class="flex flex-1 flex-col gap-3 p-4 sm:p-5">
                        <h3 class="text-base font-bold leading-snug" style="color: var(--theme-header-text-color);">
                            {{ $template['name'] }}
                        </h3>
                        @if (! empty($template['description']))
                            <p class="text-sm leading-relaxed" style="color: var(--theme-muted-text-color);">
                                {{ $template['description'] }}
                            </p>
                        @endif
                        @php
                            $useTemplateTarget = 'useTemplate('.json_encode($template['id']).')';
                        @endphp
                        <div class="mt-auto flex flex-wrap items-center gap-2 pt-1">
                            <button
                                type="button"
                                x-on:click="openPreview(@js($template['id']))"
                                class="inline-flex h-9 cursor-pointer items-center justify-center gap-2 rounded-[var(--theme-button-radius,0.75rem)] border px-3.5 text-sm font-semibold shadow-sm hover:-translate-y-px"
                                style="border-color: var(--theme-border-color); color: var(--theme-header-text-color); background: var(--theme-button-soft-bg);"
                            >
                                <i class="fa-regular fa-eye text-[11px]"></i>
                                {{ __('Preview') }}
                            </button>
                            <x-ui.button
                                type="button"
                                class="min-w-[10.5rem] flex-1 justify-center sm:flex-none"
                                wire:click="useTemplate({{ json_encode($template['id']) }})"
                                wire:loading.attr="disabled"
                                wire:target="{{ $useTemplateTarget }}"
                                :disabled="$isUsingTemplate && $usingTemplateId !== $template['id']"
                            >
                                <span wire:loading.remove wire:target="{{ $useTemplateTarget }}">{{ __('Use this template') }}</span>
                                <span wire:loading wire:target="{{ $useTemplateTarget }}">{{ __('Creating…') }}</span>
                            </x-ui.button>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    @include('appwebsitebuilder::partials.template-card-preview-script')

    @include('appwebsitebuilder::partials.website-template-preview-modal', [
        'previewTemplateName' => $previewTemplateName,
        'previewContentReady' => $previewContentReady,
        'previewTemplateContent' => $previewTemplateContent,
        'previewSite' => $previewSite,
        'previewShellKey' => 'gallery-template-preview-shell',
        'useTemplateWireTarget' => 'usePreviewedTemplate,useTemplate',
    ])
</div>
