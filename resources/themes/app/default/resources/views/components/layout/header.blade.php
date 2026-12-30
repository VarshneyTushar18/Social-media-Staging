@props([
    'searchPlaceholder' => null,
    'headerItemsStart' => [],
    'headerItemsPrimaryNav' => [],
    'headerItemsCenter' => [],
    'headerItemsEnd' => [],
    'boxedLayout' => false,
    'agencyProjectContext' => null,
    'agencyAgentSwitcherContext' => null,
])

@php
    $middleNavItems = count($headerItemsCenter) > 0 ? $headerItemsCenter : $headerItemsPrimaryNav;
@endphp

<style>
    .app-header-start { margin-inline-end: 0.75rem; }
    .app-header-start > [data-header-shrink],
    .app-header-start > [data-header-shrink] > [data-portal-tour],
    .app-header-start > div.relative { flex-shrink: 1; min-width: 0; }
    .app-header-start > [data-header-shrink] > [data-portal-tour] > :first-child,
    .app-header-start > div.relative > :first-child { max-width: 100%; }
    .app-header-start > [data-header-shrink] .uppercase,
    .app-header-start > div.relative > :first-child .uppercase { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

    [data-header-nav-menu] { flex-shrink: 0; }
    [data-header-nav] { display: none; align-items: center; justify-content: center; min-width: 0; }
    [data-header-nav] > nav { flex-shrink: 0; white-space: nowrap; }

    [data-header-nav-mode='inline'] > .app-header-start { flex-shrink: 0; margin-inline-end: 0; }
    [data-header-nav-mode='inline'] [data-header-nav-menu],
    [data-header-nav-mode='stacked'] [data-header-nav-menu] { display: none; }
    [data-header-nav-mode='inline'] > [data-header-nav] { display: flex; flex: 1 1 0%; padding-inline: 1rem; }

    [data-header-nav-mode='stacked'] { flex-wrap: wrap; padding-block: 0.75rem; row-gap: 0.625rem; }
    [data-header-nav-mode='stacked'] > .app-header-start { flex: 1 1 0%; }
    [data-header-nav-mode='stacked'] > [data-header-nav] { display: flex; order: 1; flex: 0 0 100%; }
    [data-header-nav-mode='stacked'] > [data-header-nav] > nav { flex-shrink: 1; flex-wrap: wrap; justify-content: center; max-width: 100%; }
</style>

<header class="sticky top-0 z-40 border-b border-slate-200/80 backdrop-blur-xl dark:border-slate-800" style="background-color: rgba(var(--theme-header-surface-rgb), 0.68); border-color: var(--theme-shell-border-color);">
    <div class="relative mx-auto flex min-h-[78px] w-full items-center px-2 sm:px-6 xl:px-8" @class([
        'app-theme-shell' => ! $boxedLayout,
        'max-w-[1440px]' => $boxedLayout,
    ])
        @if (count($middleNavItems) > 0)
            data-header-nav-mode="menu"
            x-data="{
                headerNavObserver: null,
                headerNavFit: null,
                init() {
                    const row = this.$el;
                    const start = row.querySelector(':scope > .app-header-start');
                    const end = row.querySelector(':scope > .app-header-end');
                    const slot = row.querySelector(':scope > [data-header-nav]');
                    const nav = slot.querySelector('nav');

                    const fit = () => {
                        if (! row.isConnected) {
                            return;
                        }

                        if (window.innerWidth < 1024) {
                            row.dataset.headerNavMode = 'menu';
                            return;
                        }

                        // Measure in the inline layout so the result does not depend on the current mode.
                        row.dataset.headerNavMode = 'inline';
                        const slotStyle = getComputedStyle(slot);
                        const room = slot.clientWidth - parseFloat(slotStyle.paddingLeft) - parseFloat(slotStyle.paddingRight);

                        if (nav.getBoundingClientRect().width > room) {
                            row.dataset.headerNavMode = 'stacked';
                        }
                    };

                    fit();
                    this.headerNavFit = fit;
                    window.addEventListener('resize', fit);

                    if (window.ResizeObserver) {
                        this.headerNavObserver = new ResizeObserver(fit);
                        [row, start, end, nav].forEach((element) => this.headerNavObserver.observe(element));
                    }

                    document.fonts?.ready.then(fit);
                },
                destroy() {
                    this.headerNavObserver?.disconnect();
                    window.removeEventListener('resize', this.headerNavFit);
                },
            }"
        @endif
    >
        <div class="app-header-start flex min-w-0 items-center">
            @if (isset($start))
                <div class="lg:hidden">
                    {{ $start }}
                </div>
            @endif

            @if ($agencyProjectContext)
                <div class="ml-2 min-w-0 sm:ml-3" data-header-shrink>
                    @include('appagencyonboarding::components.header-project-picker', ['context' => $agencyProjectContext])
                </div>
            @endif

            @if ($agencyAgentSwitcherContext)
                @include('appagencyonboarding::components.header-agent-switcher', ['context' => $agencyAgentSwitcherContext])
            @endif

            @if (count($middleNavItems) > 0)
                <div class="ml-2" data-header-nav-menu>
                    <x-ui.dropdown-menu align="left" width="auto">
                        <x-slot:trigger>
                            <button
                                type="button"
                                class="inline-flex h-11 w-11 items-center justify-center rounded-[0.75rem] border border-slate-200 text-slate-700 transition hover:border-slate-300 hover:bg-slate-50 dark:border-slate-800 dark:text-slate-100 dark:hover:border-slate-700 dark:hover:bg-slate-900"
                                style="background-color: rgba(var(--theme-header-surface-rgb), 0.9); border-color: var(--theme-shell-border-color);"
                                aria-label="{{ __('Open workspace navigation') }}"
                            >
                                <i class="fa-solid fa-rectangle-list text-[15px]"></i>
                            </button>
                        </x-slot:trigger>

                        @foreach ($middleNavItems as $item)
                            @if (! empty($item['html']))
                                {!! $item['html'] !!}
                            @elseif (! empty($item['view']))
                                @include($item['view'], $item['data'] ?? [])
                            @elseif (! empty($item['route']) || ! empty($item['label']) || ! empty($item['icon']))
                                @php
                                    $dropdownHref = $item['route'] ?? '#';
                                    $dropdownIcon = ! empty($item['icon']) ? $item['icon'] : null;
                                    $dropdownNavigate = ! empty($item['route']);
                                @endphp
                                @if ($dropdownNavigate)
                                    <x-ui.dropdown-menu-item
                                        href="{{ $dropdownHref }}"
                                        wire:navigate
                                        :icon="$dropdownIcon"
                                    >
                                        {{ __($item['label'] ?? '') }}
                                    </x-ui.dropdown-menu-item>
                                @else
                                    <x-ui.dropdown-menu-item
                                        href="{{ $dropdownHref }}"
                                        :icon="$dropdownIcon"
                                    >
                                        {{ __($item['label'] ?? '') }}
                                    </x-ui.dropdown-menu-item>
                                @endif
                            @endif
                        @endforeach
                    </x-ui.dropdown-menu>
                </div>
            @endif

            @if (count($headerItemsStart) > 0)
                <div class="hidden min-w-0 items-center gap-3 lg:flex lg:border-r lg:border-slate-200/80 lg:pr-4 dark:lg:border-slate-800/90" style="border-color: var(--theme-shell-border-color);">
                    @foreach ($headerItemsStart as $item)
                        @if (! empty($item['html']))
                            {!! $item['html'] !!}
                        @elseif (! empty($item['view']))
                            @include($item['view'], $item['data'] ?? [])
                        @elseif (! empty($item['route']) || ! empty($item['label']) || ! empty($item['icon']))
                            @php
                                $itemHref = $item['route'] ?? '#';
                                $itemIsActive = (bool) ($item['active'] ?? false);
                                $itemTitle = $item['title'] ?? $item['label'] ?? null;
                                $itemActiveClasses = $itemIsActive
                                    ? 'bg-[var(--theme-header-active)] text-[var(--theme-card-contrast-text)] shadow-[0_12px_24px_-18px_rgba(var(--theme-header-active-rgb),0.45)]'
                                    : 'text-slate-500 hover:bg-slate-50 hover:text-slate-950 dark:text-slate-400 dark:hover:bg-slate-800/80 dark:hover:text-white';
                                $itemClasses = $itemActiveClasses.' inline-flex h-11 items-center gap-2 rounded-[0.75rem] border border-slate-200/80 px-3 text-sm font-semibold transition dark:border-slate-700';
                                $itemStyle = $itemIsActive
                                    ? 'background-color: var(--theme-header-active); border-color: rgba(var(--theme-header-active-rgb), 0.22);'
                                    : 'background-color: rgba(var(--theme-header-surface-rgb), 0.9); border-color: var(--theme-shell-border-color);';
                            @endphp
                            @if (! empty($item['route']))
                                <a
                                    href="{{ $itemHref }}"
                                    class="{{ $itemClasses }}"
                                    style="{{ $itemStyle }}"
                                    @if ($itemTitle) title="{{ __($itemTitle) }}" aria-label="{{ __($itemTitle) }}" @endif
                                    wire:navigate
                                >
                                    @if (! empty($item['icon']))
                                        <i class="{{ $item['icon'] }} text-[15px]"></i>
                                    @endif
                                    @if (! empty($item['label']))
                                        <span>{{ __($item['label']) }}</span>
                                    @endif
                                </a>
                            @else
                                <a
                                    href="{{ $itemHref }}"
                                    class="{{ $itemClasses }}"
                                    style="{{ $itemStyle }}"
                                    @if ($itemTitle) title="{{ __($itemTitle) }}" aria-label="{{ __($itemTitle) }}" @endif
                                >
                                    @if (! empty($item['icon']))
                                        <i class="{{ $item['icon'] }} text-[15px]"></i>
                                    @endif
                                    @if (! empty($item['label']))
                                        <span>{{ __($item['label']) }}</span>
                                    @endif
                                </a>
                            @endif
                        @endif
                    @endforeach
                </div>
            @endif
        </div>

        @if (count($middleNavItems) > 0)
            <div data-header-nav>
                <nav class="flex w-max flex-nowrap items-center gap-0.5 rounded-[0.75rem] border border-slate-200/70 p-1.5 shadow-[0_16px_30px_-28px_rgba(15,23,42,0.24)] dark:border-slate-800" style="background-color: rgba(var(--theme-header-surface-rgb), 0.9); border-color: var(--theme-shell-border-color);">
                    @foreach ($middleNavItems as $item)
                        @if (! empty($item['html']))
                            {!! $item['html'] !!}
                        @elseif (! empty($item['view']))
                            @include($item['view'], $item['data'] ?? [])
                        @elseif (! empty($item['route']) || ! empty($item['label']) || ! empty($item['icon']))
                            @php
                                $itemHref = $item['route'] ?? '#';
                                $itemActiveClasses = ($item['active'] ?? false)
                                    ? 'bg-[var(--theme-header-active)] text-[var(--theme-card-contrast-text)] shadow-[0_12px_24px_-18px_rgba(var(--theme-header-active-rgb),0.45)]'
                                    : 'text-slate-500 hover:bg-slate-50 hover:text-slate-950 dark:text-slate-400 dark:hover:bg-slate-800/80 dark:hover:text-white';
                                $itemClasses = $itemActiveClasses.' inline-flex shrink-0 items-center gap-1.5 rounded-[0.65rem] px-2.5 py-1.5 text-[13px] font-semibold leading-none transition 2xl:text-sm';
                            @endphp
                            @if (! empty($item['route']))
                                <a
                                    href="{{ $itemHref }}"
                                    class="{{ $itemClasses }}"
                                    wire:navigate
                                >
                                    @if (! empty($item['icon']))
                                        <i class="{{ $item['icon'] }} text-[15px]"></i>
                                    @endif
                                    @if (! empty($item['label']))
                                        <span>{{ __($item['label']) }}</span>
                                    @endif
                                </a>
                            @else
                                <a
                                    href="{{ $itemHref }}"
                                    class="{{ $itemClasses }}"
                                >
                                    @if (! empty($item['icon']))
                                        <i class="{{ $item['icon'] }} text-[15px]"></i>
                                    @endif
                                    @if (! empty($item['label']))
                                        <span>{{ __($item['label']) }}</span>
                                    @endif
                                </a>
                            @endif
                        @endif
                    @endforeach
                </nav>
            </div>
        @endif

        <div class="app-header-end relative z-10 ml-auto flex shrink-0 items-center gap-2.5 md:gap-3">
            @if (trim((string) ($center ?? '')) !== '')
                <div class="hidden h-11 items-center gap-1 rounded-[0.75rem] border border-slate-200/70 px-1.5 shadow-[0_12px_24px_-20px_rgba(15,23,42,0.2)] dark:border-slate-800 md:flex" style="background-color: rgba(var(--theme-header-surface-rgb), 0.9); border-color: var(--theme-shell-border-color);">
                    {{ $center ?? '' }}
                </div>
            @endif

            <div class="flex items-center gap-2.5">
                {{ $end ?? '' }}

                @foreach ($headerItemsEnd as $item)
                    @if (! empty($item['html']))
                        {!! $item['html'] !!}
                    @elseif (! empty($item['view']))
                        @include($item['view'], $item['data'] ?? [])
                    @elseif (! empty($item['route']) || ! empty($item['label']) || ! empty($item['icon']))
                        @php
                            $itemHref = $item['route'] ?? '#';
                            $itemIsActive = (bool) ($item['active'] ?? false);
                            $itemTitle = $item['title'] ?? $item['label'] ?? null;
                            $itemActiveClasses = $itemIsActive
                                ? 'bg-[var(--theme-header-active)] text-[var(--theme-card-contrast-text)] shadow-[0_12px_24px_-18px_rgba(var(--theme-header-active-rgb),0.45)]'
                                : 'text-slate-500 hover:bg-slate-50 hover:text-slate-950 dark:text-slate-400 dark:hover:bg-slate-800/80 dark:hover:text-white';
                            $itemClasses = $itemActiveClasses.' inline-flex h-11 items-center gap-2 rounded-[0.75rem] border border-slate-200/80 px-3.5 text-sm font-semibold transition dark:border-slate-700';
                            $itemStyle = $itemIsActive
                                ? 'background-color: var(--theme-header-active); border-color: rgba(var(--theme-header-active-rgb), 0.22);'
                                : 'background-color: rgba(var(--theme-header-surface-rgb), 0.9); border-color: var(--theme-shell-border-color);';
                        @endphp
                        @if (! empty($item['route']))
                            <a
                                href="{{ $itemHref }}"
                                class="{{ $itemClasses }}"
                                style="{{ $itemStyle }}"
                                @if ($itemTitle) title="{{ __($itemTitle) }}" aria-label="{{ __($itemTitle) }}" @endif
                                wire:navigate
                            >
                                @if (! empty($item['icon']))
                                    <i class="{{ $item['icon'] }} text-[15px]"></i>
                                @endif
                                @if (! empty($item['label']))
                                    <span>{{ __($item['label']) }}</span>
                                @endif
                            </a>
                        @else
                            <a
                                href="{{ $itemHref }}"
                                class="{{ $itemClasses }}"
                                style="{{ $itemStyle }}"
                                @if ($itemTitle) title="{{ __($itemTitle) }}" aria-label="{{ __($itemTitle) }}" @endif
                            >
                                @if (! empty($item['icon']))
                                    <i class="{{ $item['icon'] }} text-[15px]"></i>
                                @endif
                                @if (! empty($item['label']))
                                    <span>{{ __($item['label']) }}</span>
                                @endif
                            </a>
                        @endif
                    @endif
                @endforeach
            </div>
        </div>
    </div>
</header>
