@props([
    'sections' => [],
    'mode' => 'desktop',
])

@php
    $icons = [
        'dashboard' => 'fa-solid fa-house',
        'blogs' => 'fa-solid fa-rss',
        'faq' => 'fa-solid fa-circle-question',
        'support' => 'fa-solid fa-life-ring',
        'mail' => 'fa-solid fa-envelopes-bulk',
        'notification' => 'fa-solid fa-bell',
        'proxy' => 'fa-solid fa-hard-drive',
        'ai-report' => 'fa-solid fa-chart-line',
        'ai-template' => 'fa-solid fa-brain',
        'plans' => 'fa-solid fa-box-open',
        'money' => 'fa-solid fa-coins',
        'coupon' => 'fa-solid fa-ticket-percent',
        'affiliate' => 'fa-solid fa-handshake-angle',
        'users' => 'fa-solid fa-users',
        'user-report' => 'fa-solid fa-chart-line',
        'themes' => 'fa-solid fa-swatchbook',
        'settings' => 'fa-solid fa-sliders',
    ];
    $agentActivePillClass = 'bg-slate-950 text-white shadow-[0_12px_24px_-18px_rgba(15,23,42,0.4)] dark:bg-white dark:text-slate-950';
    $agentInactiveRowClass = 'text-slate-600 hover:bg-slate-50 hover:text-slate-950 dark:text-slate-300 dark:hover:bg-white/[0.04] dark:hover:text-white';
@endphp

@if ($mode === 'mobile')
    <div class="mt-6 space-y-4">
        @foreach ($sections as $section)
            @php
                $sectionItems = collect($section['items'] ?? [])
                    ->flatMap(function ($item) {
                        if (! empty($item['children']) && is_array($item['children'])) {
                            return collect($item['children'])->map(function ($child) use ($item) {
                                $child['mobile_icon'] = $item['icon'] ?? 'dashboard';

                                return $child;
                            });
                        }

                        $item['mobile_icon'] = $item['icon'] ?? 'dashboard';

                        return [$item];
                    })
                    ->values();
            @endphp

            <section
                class="{{ $loop->first ? '' : 'border-t pt-4' }}"
                style="{{ $loop->first ? '' : 'border-color: rgba(var(--theme-border-color-rgb), 0.4);' }}"
                @if (($section['key'] ?? '') === 'content-tools') data-portal-tour="sidebar-agents-mobile" @endif
            >
                @if (! empty($section['label']))
                    <p class="px-2 text-[11px] font-semibold uppercase tracking-[0.24em]" style="color: var(--theme-muted-text-color);">
                        {{ __($section['label']) }}
                    </p>
                @endif

                <div class="mt-2 space-y-1">
                    @foreach ($sectionItems as $mobileLink)
                        @php
                            $iconKey = $mobileLink['mobile_icon'] ?? 'dashboard';
                            $icon = str_starts_with((string) $iconKey, 'fa-')
                                ? $iconKey
                                : ($icons[$iconKey] ?? $icons['dashboard']);
                            $isActive = (bool) ($mobileLink['active'] ?? false);
                            $isDisabled = (bool) ($mobileLink['disabled'] ?? false);
                            $href = $isDisabled ? '#' : ($mobileLink['route'] ?? '#');
                            $wireNavigate = ! $isDisabled && ! empty($mobileLink['route']);
                            $linkClass = 'group relative flex h-11 items-center rounded-[0.7rem] pl-[52px] pr-3 text-[14px] font-medium tracking-[0.005em] transition-colors duration-150';
                            $linkClass .= $isDisabled ? ' cursor-default opacity-60' : '';
                            $linkClass .= $isActive ? ' '.$agentActivePillClass.' font-semibold' : ' '.$agentInactiveRowClass;
                            $iconWrapStyle = $isActive
                                ? 'background-color: rgba(127,127,127,0.16); color: currentColor;'
                                : 'background-color: rgba(var(--theme-border-color-rgb), 0.08); color: var(--theme-sidebar-text-color);';
                        @endphp

                        @if ($wireNavigate)
                            <a
                                href="{{ $href }}"
                                wire:navigate
                                class="{{ $linkClass }}"
                            >
                                <span
                                    class="absolute left-[10px] top-1/2 inline-flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-lg border border-transparent transition-colors duration-100 dark:bg-slate-900/8"
                                    style="{{ $iconWrapStyle }}"
                                >
                                    <i class="{{ $icon }} fa-fw text-[15px] leading-none"></i>
                                </span>
                                <span class="truncate">{{ __($mobileLink['label'] ?? '') }}</span>
                            </a>
                        @else
                            <a
                                href="{{ $href }}"
                                class="{{ $linkClass }}"
                            >
                                <span
                                    class="absolute left-[10px] top-1/2 inline-flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-lg border border-transparent transition-colors duration-100 dark:bg-slate-900/8"
                                    style="{{ $iconWrapStyle }}"
                                >
                                    <i class="{{ $icon }} fa-fw text-[15px] leading-none"></i>
                                </span>
                                <span class="truncate">{{ __($mobileLink['label'] ?? '') }}</span>
                            </a>
                        @endif
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
@else
    @foreach ($sections as $section)
        <section
            class="{{ $loop->first ? '' : 'mt-2.5 border-t border-slate-300/65 pt-2.5 dark:border-slate-800' }}"
            @if (! $loop->first) style="border-color: var(--theme-border-color);" @endif
            @if (($section['key'] ?? '') === 'content-tools') data-portal-tour="sidebar-agents" @endif
        >
            @if (! empty($section['label']))
                <div class="h-5 px-2.5">
                    <p class="overflow-hidden text-[10px] font-semibold uppercase tracking-[0.16em] text-slate-500/90"
                        x-cloak
                        x-show="sidebarContentVisible"
                        x-transition:enter="transition ease-out duration-140"
                        x-transition:enter-start="opacity-0 -translate-x-1"
                        x-transition:enter-end="opacity-100 translate-x-0">
                        {{ __($section['label']) }}
                    </p>

                    <div class="flex justify-center overflow-hidden"
                        x-cloak
                        x-show="!sidebarContentVisible"
                        x-transition:enter="transition ease-out duration-100"
                        x-transition:enter-start="opacity-0"
                        x-transition:enter-end="opacity-100">
                        <span class="text-slate-400">...</span>
                    </div>
                </div>
            @endif

            <div class="mt-1 space-y-px">
                @foreach ($section['items'] as $item)
                    @php
                        $hasChildren = ! empty($item['children']);
                        $isActive = (bool) ($item['active'] ?? false);
                        $hasActiveChild = collect($item['children'] ?? [])->contains(fn ($child) => $child['active'] ?? false);
                        $isCurrent = $isActive || $hasActiveChild;
                        $isDisabled = (bool) ($item['disabled'] ?? false);
                        $agentKey = (string) ($item['agent_key'] ?? '');
                        $isAgentItem = $agentKey !== '';
                        $agentHref = $isDisabled ? '#' : ($item['route'] ?? '#');
                        $agentParentLeafActive = $isCurrent && $isAgentItem && ! $hasActiveChild;
                        $agentLeafActive = $isCurrent && $isAgentItem && ! $hasChildren;
                        $agentParentIconAccent = $agentParentLeafActive;
                        $agentParentLabelClass = ($isCurrent && $isAgentItem && $hasActiveChild)
                            ? 'font-medium text-slate-500 dark:text-slate-400'
                            : 'font-semibold';
                        $iconKey = $item['icon'] ?? 'dashboard';
                        $icon = str_starts_with($iconKey, 'fa-')
                            ? $iconKey
                            : ($icons[$iconKey] ?? $icons['dashboard']);
                        $agentAccent = filled($item['agent_color'] ?? '') ? (string) $item['agent_color'] : null;
                        $agentShort = filled($item['agent_short'] ?? '') ? (string) $item['agent_short'] : null;
                    @endphp

                    @if ($hasChildren && $isAgentItem)
                        <div x-data="{ open: {{ $isCurrent ? 'true' : 'false' }} }" class="rounded-xl">
                            <div
                                class="group relative flex w-full items-center rounded-[0.7rem] transition-colors duration-150 {{ $agentParentLeafActive ? $agentActivePillClass : '' }}"
                            >
                                <a
                                    href="{{ $agentHref }}"
                                    @if (! $isDisabled && ! empty($item['route'])) wire:navigate @endif
                                    class="relative flex min-w-0 flex-1 items-center text-left transition-colors duration-150"
                                    x-bind:class="sidebarContentVisible
                                        ? 'h-10 rounded-[0.7rem] pl-[45px] pr-2 {{ $agentParentLeafActive ? '' : ($isCurrent && $isAgentItem ? $agentInactiveRowClass : $agentInactiveRowClass) }}'
                                        : 'h-10 rounded-xl pl-[7px] pr-0 {{ $agentParentLeafActive ? '' : 'text-slate-600 dark:text-slate-300' }}'"
                                    title="{{ __($item['label']) }}"
                                >
                                    <span class="absolute left-[7px] top-1/2 inline-flex h-[1.875rem] w-[1.875rem] -translate-y-1/2 items-center justify-center rounded-lg border border-transparent transition-colors duration-100"
                                        @if ($agentParentIconAccent && $agentAccent)
                                            style="background: {{ $agentAccent }}; color: #fff;"
                                        @elseif ($agentParentIconAccent)
                                            style="background-color: rgba(127,127,127,0.16); color: currentColor;"
                                        @endif
                                        @class([
                                            'text-inherit' => $agentParentIconAccent && ! $agentAccent,
                                            '!h-[1.625rem] !w-[1.625rem]' => $agentAccent && $agentShort && ($isCurrent || $agentParentIconAccent),
                                        ])>
                                        @if ($agentAccent && $agentShort && ($isCurrent || $agentParentIconAccent))
                                            <span style="font-size: 9.5px; line-height: 1; font-weight: 600; letter-spacing: 0.04em;">{{ $agentShort }}</span>
                                        @else
                                            <i class="{{ $icon }} fa-fw text-[16px] leading-none"></i>
                                        @endif
                                    </span>
                                    <span class="min-w-0 truncate text-[13.5px] {{ $agentParentLeafActive ? 'font-semibold' : $agentParentLabelClass }} tracking-[0.005em]"
                                        x-cloak
                                        x-show="sidebarContentVisible"
                                        x-transition:enter="transition ease-out duration-140"
                                        x-transition:enter-start="opacity-0 -translate-x-1.5"
                                        x-transition:enter-end="opacity-100 translate-x-0">{{ __($item['label']) }}</span>
                                </a>
                                <button
                                    type="button"
                                    class="mr-2 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg transition hover:bg-black/[0.04] dark:hover:bg-white/[0.06] {{ $agentParentLeafActive ? 'text-inherit opacity-80' : 'text-slate-500' }}"
                                    x-cloak
                                    x-show="sidebarContentVisible"
                                    x-on:click.stop="open = ! open"
                                    :aria-expanded="open"
                                >
                                    <i class="fa-solid text-[10px]" :class="open ? 'fa-minus' : 'fa-plus'"></i>
                                </button>
                            </div>

                            <div class="relative ml-[1.75rem] mt-1 space-y-1 overflow-hidden pl-4 before:absolute before:bottom-1.5 before:left-0 before:top-1.5 before:w-px before:bg-slate-300/75 dark:before:bg-slate-700"
                                x-cloak
                                x-show="open && sidebarContentVisible"
                                x-transition:enter="transition ease-out duration-160"
                                x-transition:enter-start="opacity-0 -translate-y-1"
                                x-transition:enter-end="opacity-100 translate-y-0">
                                @foreach ($item['children'] as $child)
                                    @php
                                        $childDisabled = (bool) ($child['disabled'] ?? false);
                                        $childActive = (bool) ($child['active'] ?? false);
                                    @endphp
                                    <a
                                        href="{{ $childDisabled ? '#' : ($child['route'] ?? '#') }}"
                                        @if (! $childDisabled && ! empty($child['route'])) wire:navigate @endif
                                        class="group relative flex items-center rounded-[0.7rem] py-2 pl-4 pr-3 text-[12.5px] tracking-[0.005em] transition {{ $childDisabled ? 'cursor-default opacity-60' : '' }} {{ $childActive ? $agentActivePillClass.' font-semibold' : $agentInactiveRowClass.' font-medium' }}"
                                    >
                                        <span class="absolute left-0 top-1/2 h-px w-3 -translate-x-[1rem] -translate-y-1/2 {{ $childActive ? 'bg-current opacity-40' : 'bg-slate-300/90 dark:bg-slate-700' }}"></span>
                                        <span class="min-w-0 truncate">{{ __($child['label']) }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @elseif ($hasChildren)
                        <div x-data="{ open: {{ $isCurrent ? 'true' : 'false' }} }" class="rounded-xl">
                            <button
                                type="button"
                                class="group relative flex w-full items-center text-left transition-colors duration-150"
                                x-on:click="!sidebarContentVisible ? null : open = ! open"
                                x-bind:class="sidebarContentVisible
                                    ? '{{ $isCurrent ? 'h-10 rounded-xl pl-[45px] pr-3 text-slate-950 dark:text-white' : 'h-10 rounded-xl pl-[45px] pr-3 text-slate-600 hover:text-slate-950 dark:text-slate-300 dark:hover:text-white' }}'
                                    : '{{ $isCurrent ? 'h-10 rounded-none bg-transparent pl-[7px] pr-0 text-slate-950 shadow-none ring-0 dark:text-white' : 'h-10 rounded-none bg-transparent pl-[7px] pr-0 text-slate-600 shadow-none ring-0 dark:text-slate-300' }}'"
                                title="{{ __($item['label']) }}"
                            >
                                <span class="absolute left-[7px] top-1/2 inline-flex h-[1.875rem] w-[1.875rem] -translate-y-1/2 items-center justify-center rounded-lg border border-transparent transition-colors duration-100"
                                    x-bind:class="sidebarContentVisible
                                        ? '{{ $isCurrent ? 'shadow-[0_10px_18px_-16px_rgba(var(--theme-accent-rgb),0.32)]' : 'bg-transparent text-slate-500 group-hover:border-[color:rgba(var(--theme-accent-rgb),0.16)] group-hover:bg-[color:rgba(var(--theme-accent-rgb),0.12)] group-hover:text-[var(--theme-accent)] dark:text-slate-300 dark:group-hover:border-[color:rgba(var(--theme-accent-rgb),0.22)] dark:group-hover:bg-[color:rgba(var(--theme-accent-rgb),0.16)] dark:group-hover:text-[var(--theme-accent)]' }}'
                                        : '{{ $isCurrent ? 'bg-[var(--theme-accent)] text-white shadow-[0_10px_18px_-14px_rgba(var(--theme-accent-rgb),0.65)] dark:bg-[var(--theme-accent)] dark:text-white' : 'bg-transparent text-slate-600 group-hover:text-slate-900 dark:text-slate-200 dark:group-hover:text-white' }}'"
                                    @if ($isCurrent)
                                        x-bind:style="sidebarContentVisible ? 'border-color: rgba(var(--theme-accent-rgb), 0.16); background-color: rgba(var(--theme-accent-rgb), 0.12); color: var(--theme-accent);' : ''"
                                    @endif>
                                    <i class="{{ $icon }} fa-fw text-[16px] leading-none"></i>
                                </span>
                                <span class="min-w-0 truncate text-[13.5px] font-medium tracking-[0.005em] {{ $isCurrent ? 'text-slate-950 dark:text-white' : 'text-slate-700 dark:text-slate-300' }}"
                                    x-cloak
                                    x-show="sidebarContentVisible"
                                    x-transition:enter="transition ease-out duration-140"
                                    x-transition:enter-start="opacity-0 -translate-x-1.5"
                                    x-transition:enter-end="opacity-100 translate-x-0">{{ __($item['label']) }}</span>
                                <span class="ml-auto inline-flex h-5 w-5 items-center justify-center text-slate-500"
                                    x-cloak
                                    x-show="sidebarContentVisible"
                                    x-transition:enter="transition ease-out duration-120"
                                    x-transition:enter-start="opacity-0"
                                    x-transition:enter-end="opacity-100">
                                    <i class="fa-solid text-[10px]" :class="open ? 'fa-minus' : 'fa-plus'"></i>
                                </span>
                            </button>

                            <div class="relative ml-[1.75rem] mt-1 space-y-1 overflow-hidden pl-4 before:absolute before:bottom-1.5 before:left-0 before:top-1.5 before:w-px before:bg-slate-300/75 dark:before:bg-slate-700"
                                x-cloak
                                x-show="open && sidebarContentVisible"
                                x-transition:enter="transition ease-out duration-160"
                                x-transition:enter-start="opacity-0 -translate-y-1"
                                x-transition:enter-end="opacity-100 translate-y-0">
                                @foreach ($item['children'] as $child)
                                    @php($childDisabled = (bool) ($child['disabled'] ?? false))
                                    <a
                                        href="{{ $childDisabled ? '#' : ($child['route'] ?? '#') }}"
                                        @if (! $childDisabled && ! empty($child['route'])) wire:navigate @endif
                                        class="{{ ($child['active'] ?? false) ? 'text-slate-900 dark:text-white' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white' }} group relative flex items-center rounded-lg px-3 py-1.5 text-[12.5px] font-medium tracking-[0.005em] transition {{ $childDisabled ? 'cursor-default opacity-60' : '' }}"
                                    >
                                        <span class="absolute left-0 top-1/2 h-px w-3 -translate-x-[1rem] -translate-y-1/2 {{ ($child['active'] ?? false) ? 'bg-slate-400 dark:bg-slate-500' : 'bg-slate-300/90 dark:bg-slate-700' }}"></span>
                                        <span class="truncate">{{ __($child['label']) }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <a
                            href="{{ $isDisabled ? '#' : ($item['route'] ?? '#') }}"
                            @if (! $isDisabled && ! empty($item['route'])) wire:navigate @endif
                            class="group relative flex min-w-0 items-center gap-1 transition-colors duration-150 {{ $isDisabled ? 'cursor-default' : '' }} {{ $agentLeafActive ? $agentActivePillClass : '' }}"
                            x-bind:class="sidebarContentVisible
                                ? '{{ $isCurrent && ! $isAgentItem ? 'h-10 rounded-xl pl-[45px] pr-2 text-slate-950 dark:text-white' : 'h-10 rounded-[0.7rem] pl-[45px] pr-2' }} {{ $agentLeafActive ? 'font-semibold' : ($isCurrent ? ($isAgentItem ? '' : '') : $agentInactiveRowClass) }}'
                                : '{{ $isCurrent ? 'h-10 rounded-none bg-transparent pl-[7px] pr-0 '.($isAgentItem ? 'text-slate-600 dark:text-slate-300' : 'text-slate-950 shadow-none ring-0 dark:text-white') : 'h-10 rounded-none bg-transparent pl-[7px] pr-0 text-slate-600 shadow-none ring-0 dark:text-slate-300' }}'"
                            title="{{ trim(__($item['label']).(! empty($item['suffix']) ? ' · '.$item['suffix'] : '')) }}"
                        >
                                <span class="absolute left-[7px] top-1/2 inline-flex h-[1.875rem] w-[1.875rem] -translate-y-1/2 items-center justify-center rounded-lg border border-transparent transition-colors duration-100"
                                    x-bind:class="sidebarContentVisible
                                    ? '{{ $agentLeafActive ? '' : ($isCurrent ? 'shadow-[0_10px_18px_-16px_rgba(var(--theme-accent-rgb),0.32)]' : 'bg-transparent text-slate-500 group-hover:border-[color:rgba(var(--theme-accent-rgb),0.16)] group-hover:bg-[color:rgba(var(--theme-accent-rgb),0.12)] group-hover:text-[var(--theme-accent)] dark:text-slate-300 dark:group-hover:border-[color:rgba(var(--theme-accent-rgb),0.22)] dark:group-hover:bg-[color:rgba(var(--theme-accent-rgb),0.16)] dark:group-hover:text-[var(--theme-accent)]') }}'
                                    : '{{ $isCurrent ? 'bg-[var(--theme-accent)] text-white shadow-[0_10px_18px_-14px_rgba(var(--theme-accent-rgb),0.65)] dark:bg-[var(--theme-accent)] dark:text-white' : 'bg-transparent text-slate-600 group-hover:text-slate-900 dark:text-slate-200 dark:group-hover:text-white' }}'"
                                @if ($agentLeafActive && $agentAccent)
                                    style="background: {{ $agentAccent }}; color: #fff;"
                                @elseif ($agentLeafActive)
                                    style="background-color: rgba(127,127,127,0.16); color: currentColor;"
                                @elseif ($isCurrent && ! $isAgentItem)
                                    x-bind:style="sidebarContentVisible ? 'border-color: rgba(var(--theme-accent-rgb), 0.16); background-color: rgba(var(--theme-accent-rgb), 0.12); color: var(--theme-accent);' : ''"
                                @endif
                                @class([
                                    'text-inherit' => $agentLeafActive && ! $agentAccent,
                                    '!h-[1.625rem] !w-[1.625rem]' => $agentLeafActive && $agentAccent && $agentShort,
                                ])>
                                @if ($agentLeafActive && $agentAccent && $agentShort)
                                    <span style="font-size: 9.5px; line-height: 1; font-weight: 600; letter-spacing: 0.04em;">{{ $agentShort }}</span>
                                @else
                                    <i class="{{ $icon }} fa-fw text-[16px] leading-none"></i>
                                @endif
                            </span>
                            <span class="min-w-0 flex-1 truncate text-[13.5px] tracking-[0.005em] {{ $isDisabled ? 'text-slate-500 dark:text-slate-400' : '' }} {{ $agentLeafActive || ($isCurrent && $isAgentItem) ? 'font-semibold' : 'font-medium' }} {{ $isCurrent && ! $isAgentItem ? 'text-slate-950 dark:text-white' : '' }}"
                                x-cloak
                                x-show="sidebarContentVisible"
                                x-transition:enter="transition ease-out duration-140"
                                x-transition:enter-start="opacity-0 -translate-x-1.5"
                                x-transition:enter-end="opacity-100 translate-x-0">{{ __($item['label']) }}</span>
                            @if (! empty($item['suffix']))
                                <span
                                    @class([
                                        'ml-auto shrink-0 whitespace-nowrap rounded-md border px-1.5 py-px text-[9px] font-semibold uppercase leading-none tracking-[0.12em]' => $isDisabled,
                                        'text-[12px] text-slate-400 group-hover:text-slate-500' => ! $isDisabled,
                                    ])
                                    @if ($isDisabled)
                                        style="border-color: color-mix(in srgb, var(--theme-border-color) 78%, transparent 22%); background: color-mix(in srgb, var(--theme-muted-text-color) 10%, var(--theme-sidebar-bg) 90%); color: var(--theme-muted-text-color);"
                                    @endif
                                    x-cloak
                                    x-show="sidebarContentVisible"
                                    x-transition:enter="transition ease-out duration-120"
                                    x-transition:enter-start="opacity-0"
                                    x-transition:enter-end="opacity-100"
                                >{{ $item['suffix'] }}</span>
                            @endif
                        </a>
                    @endif
                @endforeach
            </div>
        </section>
    @endforeach
@endif
