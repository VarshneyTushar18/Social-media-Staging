@php
    $plan = is_array($wizardStructurePlan ?? null) ? $wizardStructurePlan : [];
    $pages = is_array($plan['pages'] ?? null) ? $plan['pages'] : [];
    $siteName = trim((string) ($wizardSiteName ?? ''));
    $displaySiteName = $siteName !== '' ? $siteName : __('Untitled');
    $logoUrl = trim((string) ($siteLogoUrl ?? ''));
    $pageCount = count($pages);
    $summaryBoxStyle = 'border-color: rgba(var(--theme-accent-rgb), 0.2); background: rgba(var(--theme-accent-rgb), 0.07);';
    $labelStyle = 'color: var(--theme-muted-text-color);';
    $cardStyle = 'border-color: rgba(var(--theme-border-color-rgb), 0.5); background: var(--theme-surface-overlay);';
@endphp

<div class="wizard-review-summary mt-1 space-y-3 sm:space-y-4">
    @error('structureConfirm')
        <x-ui.alert variant="danger" :description="$message" inline />
    @enderror
    @error('structureEdit')
        <x-ui.alert variant="danger" :description="$message" inline />
    @enderror

    @if ($structureDetectUsedFallback ?? false)
        <x-ui.alert variant="info" :description="__('Structure detection used a basic fallback.')" inline />
    @endif

    <section class="rounded-xl border p-4 sm:p-5" style="{{ $summaryBoxStyle }}">
        <p class="text-[10px] font-bold uppercase tracking-[0.18em]" style="{{ $labelStyle }}">{{ __('Site name') }}</p>
        <div class="mt-2.5 flex min-w-0 items-center gap-3">
            @if ($logoUrl !== '')
                <img
                    src="{{ $logoUrl }}"
                    alt="{{ $displaySiteName }}"
                    class="h-10 w-10 shrink-0 rounded-lg object-cover"
                    style="border: 1px solid rgba(var(--theme-border-color-rgb), 0.5);"
                />
            @endif
            <p @class([
                'min-w-0 truncate font-semibold',
                'text-xl' => $siteName !== '',
                'text-lg italic opacity-80' => $siteName === '',
            ]) style="color: var(--theme-header-text-color);">{{ $displaySiteName }}</p>
        </div>
    </section>

    @if ($pageCount > 0)
        <section class="rounded-xl border p-4 sm:p-5" style="{{ $summaryBoxStyle }}">
            <p class="mb-4 text-[10px] font-bold uppercase tracking-[0.18em]" style="{{ $labelStyle }}">
                {{ __('Pages') }}
                <span class="font-semibold tabular-nums" style="color: var(--theme-header-text-color);">({{ $pageCount }})</span>
            </p>

            <ul class="space-y-4">
                @foreach ($pages as $page)
                    @php
                        $pageSlug = (string) ($page['slug'] ?? '');
                        $pageLabel = trim((string) ($page['name'] ?? ''));
                        if ($pageLabel === '') {
                            $pageLabel = $pageSlug !== '' ? ucfirst(str_replace('_', ' ', $pageSlug)) : '';
                        }
                        $sections = is_array($page['sections'] ?? null) ? $page['sections'] : [];
                        $sections = collect($sections)
                            ->filter(fn ($s) => is_array($s))
                            ->sortBy(fn ($s) => (int) ($s['order'] ?? 0))
                            ->values()
                            ->all();
                        $sectionCount = count($sections);
                    @endphp
                    @if ($pageLabel === '' || $pageSlug === '')
                        @continue
                    @endif
                    <li
                        class="wizard-review-page overflow-visible rounded-xl border px-3.5 py-3 sm:px-4 sm:py-3.5"
                        style="{{ $cardStyle }}"
                    >
                        <div class="flex min-w-0 items-center gap-2.5">
                            <span class="h-2 w-2 shrink-0 rounded-full" style="background: var(--theme-accent);" aria-hidden="true"></span>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold" style="color: var(--theme-header-text-color);">
                                    {{ $pageLabel }}
                                </p>
                                @if ($sectionCount > 0)
                                    <p class="text-[11px] tabular-nums" style="color: var(--theme-muted-text-color);">
                                        {{ trans_choice(':count section|:count sections', $sectionCount, ['count' => $sectionCount]) }}
                                    </p>
                                @endif
                            </div>
                        </div>

                        <ul class="mt-3 flex flex-wrap gap-2" role="list">
                            @foreach ($sections as $section)
                                @php
                                    $sectionId = trim((string) ($section['id'] ?? ''));
                                    $sectionName = trim((string) ($section['name'] ?? ''));
                                    $sectionType = strtolower(trim((string) ($section['type'] ?? '')));
                                    if ($sectionType !== '') {
                                        $pillLabel = ucwords(str_replace('_', ' ', $sectionType));
                                    } elseif ($sectionName !== '') {
                                        $pillLabel = $sectionName;
                                    } else {
                                        $pillLabel = '';
                                    }
                                    $canRemoveSection = $sectionId !== '' && $sectionCount > 1;
                                @endphp
                                @if ($pillLabel === '')
                                    @continue
                                @endif
                                <li>
                                    <span
                                        class="inline-flex max-w-full items-center gap-1 rounded-lg pl-2.5 pr-1 py-1 text-xs font-medium leading-snug"
                                        style="background: rgba(var(--theme-border-color-rgb), 0.35); color: var(--theme-header-text-color);"
                                        @if ($sectionName !== '' && $sectionName !== $pillLabel)
                                            title="{{ $sectionName }}"
                                        @endif
                                    >
                                        <span class="truncate">{{ $pillLabel }}</span>
                                        @if ($canRemoveSection)
                                            <button
                                                type="button"
                                                wire:click="removeStructureSection('{{ $pageSlug }}', '{{ $sectionId }}')"
                                                wire:loading.attr="disabled"
                                                wire:target="removeStructureSection"
                                                class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-md text-[10px] hover:opacity-80"
                                                style="color: var(--theme-muted-text-color);"
                                                aria-label="{{ __('Remove :section', ['section' => $pillLabel]) }}"
                                            >
                                                <i class="fa-solid fa-xmark"></i>
                                            </button>
                                        @endif
                                    </span>
                                </li>
                            @endforeach
                        </ul>

                        @if ($sections === [])
                            <p class="mt-2 text-xs" style="color: var(--theme-muted-text-color);">{{ __('No sections on this page yet.') }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @else
        <x-ui.alert variant="warning" :description="__('No pages detected. Go back and run detection from your description.')" inline />
    @endif
</div>