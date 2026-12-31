@php
    use Modules\AppTeams\Support\TeamAgentModuleCatalog;

    $memberInitial = strtoupper(substr(trim($member->name), 0, 1) ?: '?');
    $underDevelopmentAgents = TeamAgentModuleCatalog::underDevelopmentAgentKeys();
    $groupsPayload = collect($teamPermissionGroups ?? [])
        ->map(fn (array $group): array => [
            'key' => (string) $group['key'],
            'label' => (string) $group['label'],
            'color' => (string) ($group['color'] ?? '#6366f1'),
            'underDevelopment' => in_array((string) $group['key'], $underDevelopmentAgents, true),
            'items' => collect($group['items'] ?? [])->map(fn (string $label, string $key): array => [
                'key' => (string) $key,
                'label' => (string) $label,
            ])->values()->all(),
        ])
        ->values()
        ->all();
    $totalPermissions = collect($teamPermissionGroups ?? [])
        ->filter(fn (array $group): bool => ! in_array((string) ($group['key'] ?? ''), $underDevelopmentAgents, true))
        ->sum(fn (array $group): int => count($group['items'] ?? []));
    $closeEvent = 'member-permissions-close-'.$member->id;
@endphp

<x-ui.modal
    width="xl"
    :dismissible="true"
    :close-event="$closeEvent"
    body-class="!overflow-hidden !p-0"
    footer-class="!justify-between !gap-4 !px-5 !py-4 sm:!px-6"
>
    <x-slot:trigger>
        <x-ui.button type="button" size="sm" variant="outline">{{ __('Edit permissions') }}</x-ui.button>
    </x-slot:trigger>

    @if ($isOwner)
        <p class="px-5 py-6 text-sm leading-7 sm:px-6" style="color: var(--theme-muted-text-color);">
            {{ __('Team owner always has full permissions across this workspace.') }}
        </p>
    @else
        <div
            class="flex h-full min-h-0 max-h-[min(85vh,42rem)] flex-col"
            wire:key="member-permissions-modal-{{ $member->id }}"
            x-data="{
                search: '',
                activeGroup: @js($groupsPayload[0]['key'] ?? 'workspace'),
                groups: @js($groupsPayload),
                selected: @entangle('memberPermissions.'.$member->id),
                memberId: {{ (int) $member->id }},
                totalPermissions: {{ $totalPermissions }},
                groupCount(groupKey) {
                    const group = this.groups.find((item) => item.key === groupKey);
                    if (! group) {
                        return { selected: 0, total: 0 };
                    }
                    const keys = group.items.map((item) => item.key);
                    const selected = (this.selected ?? []).filter((key) => keys.includes(key)).length;

                    return { selected, total: keys.length };
                },
                activeGroupMeta() {
                    return this.groups.find((item) => item.key === this.activeGroup) ?? this.groups[0] ?? { items: [], label: '', key: 'workspace', color: '#6366f1' };
                },
                visibleItems() {
                    const query = this.search.trim().toLowerCase();

                    if (query === '') {
                        if (this.isUnderDevelopment(this.activeGroup)) {
                            return [];
                        }

                        return this.activeGroupMeta().items.map((item) => ({
                            ...item,
                            groupKey: this.activeGroup,
                        }));
                    }

                    const results = [];

                    this.groups.forEach((group) => {
                        if (group.underDevelopment) {
                            return;
                        }

                        group.items.forEach((item) => {
                            if (item.label.toLowerCase().includes(query)
                                || item.key.toLowerCase().includes(query)) {
                                results.push({
                                    ...item,
                                    groupKey: group.key,
                                    groupLabel: group.label,
                                });
                            }
                        });
                    });

                    return results;
                },
                isSearchActive() {
                    return this.search.trim() !== '';
                },
                isUnderDevelopment(groupKey) {
                    const group = this.groups.find((item) => item.key === groupKey);

                    return Boolean(group?.underDevelopment);
                },
                groupCountLabel(groupKey) {
                    if (this.isUnderDevelopment(groupKey)) {
                        return @js(__('Soon'));
                    }

                    const counts = this.groupCount(groupKey);

                    return counts.selected + '/' + counts.total;
                },
                isSelected(key) {
                    return (this.selected ?? []).includes(key);
                },
                toggle(key) {
                    const list = [...(this.selected ?? [])];
                    const index = list.indexOf(key);

                    if (index >= 0) {
                        list.splice(index, 1);
                    } else {
                        list.push(key);
                    }

                    this.selected = list;
                },
                selectedTotal() {
                    return (this.selected ?? []).length;
                },
                allActiveSelected() {
                    const keys = this.activeGroupMeta().items.map((item) => item.key);

                    return keys.length > 0 && keys.every((key) => this.isSelected(key));
                },
                toggleActiveGroup(selectAll) {
                    $wire.setMemberPermissionGroup(this.memberId, this.activeGroup, selectAll);
                },
            }"
        >
            <div class="flex shrink-0 items-start gap-4 border-b px-5 py-5 sm:px-6" style="border-color: rgba(var(--theme-border-color-rgb), 0.55);">
                <span
                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl text-lg font-bold text-white"
                    style="background: linear-gradient(135deg, #6366f1, #4f46e5);"
                >{{ $memberInitial }}</span>
                <div class="min-w-0 flex-1">
                    <h3 class="text-lg font-semibold tracking-[-0.02em]" style="color: var(--theme-header-text-color);">{{ __('Permissions') }}</h3>
                    <p class="mt-1 text-sm leading-6" style="color: var(--theme-muted-text-color);">
                        {{ __('Choose what :name can manage inside the workspace.', ['name' => $member->name]) }}
                    </p>
                </div>
            </div>

            <div class="shrink-0 border-b px-5 py-4 sm:px-6" style="border-color: rgba(var(--theme-border-color-rgb), 0.45);">
                <div
                    class="flex h-11 items-center gap-3 rounded-xl border px-4 transition focus-within:border-[var(--theme-accent)] focus-within:ring-4 focus-within:ring-[color:rgba(var(--theme-accent-rgb),0.10)]"
                    style="border-color: rgba(var(--theme-border-color-rgb), 0.55); background-color: var(--theme-input-surface);"
                >
                    <i class="fa-solid fa-magnifying-glass shrink-0 text-sm" style="color: var(--theme-muted-text-color);"></i>
                    <input
                        type="search"
                        x-model="search"
                        placeholder="{{ __('Search permissions') }}"
                        class="min-w-0 flex-1 border-0 bg-transparent p-0 text-sm font-medium outline-none focus:ring-0"
                        style="color: var(--theme-input-text);"
                    />
                </div>
            </div>

            <div class="grid min-h-0 flex-1 gap-0 overflow-hidden lg:grid-cols-[15rem_minmax(0,1fr)]">
                <div
                    data-ui-modal-scroll
                    class="max-h-[12rem] min-h-0 shrink-0 space-y-1 overflow-y-auto overscroll-contain border-b p-3 lg:max-h-none lg:shrink lg:border-b-0 lg:border-r lg:py-4"
                    style="border-color: rgba(var(--theme-border-color-rgb), 0.45); -webkit-overflow-scrolling: touch;"
                >
                    <template x-for="group in groups" :key="group.key">
                        <button
                            type="button"
                            class="flex w-full items-center justify-between gap-2 rounded-xl border px-3 py-2.5 text-left text-sm font-semibold transition"
                            x-bind:style="activeGroup === group.key
                                ? 'border-color: rgba(var(--theme-accent-rgb), 0.45); background-color: rgba(var(--theme-accent-rgb), 0.08); color: var(--theme-header-text-color);'
                                : 'border-color: transparent; color: var(--theme-muted-text-color);'"
                            x-on:click="activeGroup = group.key; search = ''"
                        >
                            <span class="flex min-w-0 items-center gap-2">
                                <span class="h-2.5 w-2.5 shrink-0 rounded-full" x-bind:style="'background-color: ' + group.color"></span>
                                <span class="truncate" x-text="group.label"></span>
                            </span>
                            <span class="shrink-0 text-xs font-medium tabular-nums" x-text="groupCountLabel(group.key)"></span>
                        </button>
                    </template>
                </div>

                <div
                    data-ui-modal-scroll
                    class="min-h-0 flex-1 overflow-y-auto overscroll-contain p-4 sm:p-5"
                    style="-webkit-overflow-scrolling: touch;"
                >
                    <div
                        x-show="! isSearchActive() && isUnderDevelopment(activeGroup)"
                        x-cloak
                        class="flex min-h-[14rem] flex-col items-center justify-center rounded-2xl border px-6 py-10 text-center"
                        style="border-color: rgba(var(--theme-border-color-rgb), 0.55); background-color: color-mix(in srgb, var(--theme-surface-base) 92%, transparent);"
                    >
                        <span
                            class="mb-4 inline-flex h-14 w-14 items-center justify-center rounded-2xl text-xl"
                            style="background: rgba(var(--theme-accent-rgb), 0.12); color: var(--theme-accent);"
                        >
                            <i class="fa-solid fa-screwdriver-wrench"></i>
                        </span>
                        <p class="text-base font-semibold" style="color: var(--theme-header-text-color);">{{ __('Under development') }}</p>
                        <p class="mt-1 text-sm font-semibold uppercase tracking-[0.14em]" style="color: var(--theme-accent);">{{ __('Coming soon') }}</p>
                        <p class="mt-3 max-w-sm text-sm leading-6" style="color: var(--theme-muted-text-color);">
                            {{ __('Member permissions for this area are not available yet. You can configure other workspace permissions now.') }}
                        </p>
                    </div>

                    <div x-show="isSearchActive() || ! isUnderDevelopment(activeGroup)">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="h-2.5 w-2.5 rounded-full" x-bind:style="'background-color: ' + (isSearchActive() ? 'var(--theme-muted-text-color)' : (activeGroupMeta().color || '#6366f1'))"></span>
                            <p class="text-sm font-semibold" style="color: var(--theme-header-text-color);">
                                <span x-show="! isSearchActive()" x-text="activeGroupMeta().label"></span>
                                <span x-show="isSearchActive()" x-cloak>{{ __('Search results') }}</span>
                                <span x-show="! isSearchActive()" class="font-medium" style="color: var(--theme-muted-text-color);">
                                    <span x-text="groupCount(activeGroup).selected"></span>
                                    {{ __('of') }}
                                    <span x-text="groupCount(activeGroup).total"></span>
                                </span>
                            </p>
                        </div>
                        <button
                            type="button"
                            class="text-xs font-semibold transition hover:opacity-80"
                            style="color: var(--theme-accent);"
                            x-show="! isSearchActive()"
                            x-on:click="toggleActiveGroup(! allActiveSelected())"
                            x-text="allActiveSelected() ? @js(__('Clear all')) : @js(__('Select all'))"
                        ></button>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <template x-for="item in visibleItems()" :key="item.groupKey + '-' + item.key">
                            <label
                                class="relative flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition"
                                x-bind:style="isSelected(item.key)
                                    ? 'border-color: rgba(var(--theme-accent-rgb), 0.42); background-color: rgba(var(--theme-accent-rgb), 0.07);'
                                    : 'border-color: rgba(var(--theme-border-color-rgb), 0.55); background-color: color-mix(in srgb, var(--theme-surface-base) 92%, transparent);'"
                            >
                                <input
                                    type="checkbox"
                                    class="peer sr-only"
                                    x-bind:checked="isSelected(item.key)"
                                    x-on:change="toggle(item.key)"
                                >
                                <span
                                    class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-md border transition"
                                    x-bind:style="isSelected(item.key)
                                        ? 'border-color: var(--theme-accent); background-color: var(--theme-accent); color: white;'
                                        : 'border-color: rgba(var(--theme-border-color-rgb), 0.65);'"
                                >
                                    <i class="fa-solid fa-check text-[10px]" x-show="isSelected(item.key)" x-cloak></i>
                                </span>
                                <span class="min-w-0">
                                    <span class="block text-sm font-semibold leading-5" style="color: var(--theme-header-text-color);" x-text="item.label"></span>
                                    <span
                                        x-show="isSearchActive() && item.groupLabel"
                                        x-cloak
                                        class="mt-1 block text-[11px] font-medium uppercase tracking-[0.12em]"
                                        style="color: var(--theme-muted-text-color);"
                                        x-text="item.groupLabel"
                                    ></span>
                                </span>
                            </label>
                        </template>
                    </div>

                    <p x-show="visibleItems().length === 0 && (isSearchActive() || ! isUnderDevelopment(activeGroup))" x-cloak class="py-8 text-center text-sm" style="color: var(--theme-muted-text-color);">
                        {{ __('No permissions match your search.') }}
                    </p>
                    </div>
                </div>
            </div>

            <div
                class="flex shrink-0 flex-col gap-3 border-t px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6"
                style="border-color: rgba(var(--theme-border-color-rgb), 0.55); background-color: color-mix(in srgb, var(--theme-border-color) 12%, var(--theme-surface-overlay));"
            >
                <p class="text-sm font-medium" style="color: var(--theme-muted-text-color);">
                    <span x-text="selectedTotal()"></span>
                    {{ __('of') }}
                    {{ $totalPermissions }}
                    {{ __('permissions selected') }}
                </p>
                <div class="flex items-center justify-end gap-3">
                    <x-ui.button
                        type="button"
                        size="sm"
                        variant="outline"
                        x-on:click="$dispatch('{{ $closeEvent }}')"
                    >
                        {{ __('Cancel') }}
                    </x-ui.button>
                    <x-ui.button
                        type="button"
                        size="sm"
                        wire:click="updateMemberPermissions({{ $member->id }})"
                        wire:loading.attr="disabled"
                        wire:target="updateMemberPermissions"
                    >
                        <span wire:loading.remove wire:target="updateMemberPermissions">{{ __('Save permissions') }}</span>
                        <span wire:loading wire:target="updateMemberPermissions">{{ __('Saving...') }}</span>
                    </x-ui.button>
                </div>
            </div>
        </div>
    @endif

    @if ($isOwner)
        <x-slot:footer>
            <div class="flex w-full justify-end">
                <x-ui.button type="button" size="sm" variant="outline" x-on:click="$dispatch('{{ $closeEvent }}')">{{ __('Close') }}</x-ui.button>
            </div>
        </x-slot:footer>
    @endif
</x-ui.modal>