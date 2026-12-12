@props([
    'template',
    'gallerySiteType' => '',
    'isPopular' => false,
    'compact' => false,
    'categorySlug' => null,
    'categoryLabel' => null,
])

@php
    use Modules\AppWebsiteBuilder\Support\WebsiteTemplates;

    $templateId = (string) ($template['id'] ?? '');
    $typeForCard = $gallerySiteType !== ''
        ? $gallerySiteType
        : (string) ($categoryLabel ?? '');
    $cardEmbedUrl = route('portal.agents.website.templates.card-preview', array_filter([
        'templateId' => $templateId,
        'card' => 1,
        'type' => $typeForCard !== '' ? $typeForCard : null,
    ]));
    $featureTags = $compact
        ? []
        : array_slice(WebsiteTemplates::featureTagsForSiteType($typeForCard !== '' ? $typeForCard : __('My website'), $templateId), 0, 2);
    $previewHeights = $compact
        ? 'h-[min(38vh,320px)] sm:h-[min(36vh,300px)]'
        : 'h-[min(70vh,720px)] sm:h-[min(62vh,680px)] lg:h-[min(58vh,640px)]';
@endphp

<article
    class="flex h-full flex-col overflow-hidden rounded-[var(--theme-card-radius,0.875rem)] border shadow-sm transition hover:-translate-y-px hover:shadow-md"
    style="border-color: var(--theme-border-color); background: var(--theme-surface-overlay);"
>
    <div
        class="relative {{ $previewHeights }} w-full shrink-0 overflow-hidden border-b"
        style="border-color: var(--theme-border-color); background: rgba(var(--theme-border-color-rgb), 0.08);"
        data-tc-fit="page"
    >
        @if ($isPopular || ($compact && $categoryLabel))
            <div class="pointer-events-none absolute left-3 top-3 z-10 flex flex-wrap gap-1.5">
                @if ($isPopular)
                    <span
                        class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide shadow-sm"
                        style="background-color: var(--theme-accent); color: var(--theme-button-text-color);"
                    >
                        {{ __('Popular') }}
                    </span>
                @endif
                @if ($compact && $categoryLabel)
                    <span
                        class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold shadow-sm"
                        style="background-color: color-mix(in srgb, var(--theme-card-background-color) 94%, transparent); color: var(--theme-muted-text-color); border: 1px solid var(--theme-border-color);"
                    >
                        {{ $categoryLabel }}
                    </span>
                @endif
            </div>
        @endif

        @include('appwebsitebuilder::partials.template-card-embed-preview', [
            'embedUrl' => $cardEmbedUrl,
            'priority' => ! $compact,
            'class' => 'absolute inset-0 h-full w-full',
        ])
    </div>

    <div class="flex flex-1 flex-col gap-2 p-4 sm:gap-3 sm:p-5">
        <div class="flex min-w-0 items-start justify-between gap-2">
            <h3 @class([
                'font-bold leading-snug',
                'text-sm sm:text-base' => $compact,
                'text-base' => ! $compact,
            ]) style="color: var(--theme-header-text-color);">
                {{ $template['name'] }}
            </h3>
            @if ($isPopular && ! $compact)
                <span
                    class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide"
                    style="background-color: color-mix(in srgb, var(--theme-accent) 14%, transparent); color: var(--theme-accent);"
                >
                    {{ __('Popular') }}
                </span>
            @endif
        </div>

        @if (! empty($template['description']))
            <p @class([
                'leading-relaxed',
                'line-clamp-2 text-xs sm:text-sm' => $compact,
                'text-sm' => ! $compact,
            ]) style="color: var(--theme-muted-text-color);">
                {{ $template['description'] }}
            </p>
        @endif

        @if ($featureTags !== [])
            <div class="flex flex-wrap gap-1.5">
                @foreach ($featureTags as $tag)
                    <span
                        class="rounded-md px-1.5 py-0.5 text-[10px] font-medium"
                        style="background-color: color-mix(in srgb, var(--theme-accent) 10%, transparent); color: var(--theme-muted-text-color);"
                    >
                        {{ $tag }}
                    </span>
                @endforeach
            </div>
        @endif

        <div class="mt-auto flex flex-wrap items-center gap-2 pt-1">
            <button
                type="button"
                x-on:click="openPreview(@js($templateId))"
                class="inline-flex h-9 cursor-pointer items-center justify-center gap-2 rounded-[var(--theme-button-radius,0.75rem)] border px-3.5 text-sm font-semibold shadow-sm hover:-translate-y-px"
                style="border-color: var(--theme-border-color); color: var(--theme-header-text-color); background: var(--theme-button-soft-bg);"
            >
                <i class="fa-regular fa-eye text-[11px]"></i>
                {{ __('Preview') }}
            </button>
            @if ($compact && is_string($categorySlug) && $categorySlug !== '')
                <button
                    type="button"
                    wire:click="filterCategory('{{ $categorySlug }}')"
                    class="inline-flex h-9 items-center justify-center gap-1 rounded-[var(--theme-button-radius,0.75rem)] px-3 text-xs font-semibold transition hover:opacity-80 sm:text-sm"
                    style="color: var(--theme-accent);"
                >
                    {{ __('Browse :category', ['category' => $categoryLabel ?? __('category')]) }}
                    <i class="fi fi-rr-angle-small-right text-sm"></i>
                </button>
            @endif
        </div>
    </div>
</article>