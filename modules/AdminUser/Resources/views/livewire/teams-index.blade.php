@php
    $metricCards = [
        [
            'label' => __('Total agencies'),
            'value' => number_format($metrics['agencies']),
            'description' => __('Customer workspaces'),
            'tone' => '#2f6fdd',
        ],
        [
            'label' => __('Total teams'),
            'value' => number_format($metrics['teams']),
            'description' => __('Across all agencies'),
            'tone' => '#7c3aed',
        ],
        [
            'label' => __('Total members'),
            'value' => number_format($metrics['members']),
            'description' => __('Team memberships'),
            'tone' => '#10b981',
        ],
    ];

    $statusOptions = [
        '' => __('All status'),
        'active' => __('Active'),
        'inactive' => __('Inactive'),
        'needs_owner' => __('Needs owner'),
    ];

    $exportQuery = http_build_query(array_filter([
        'search' => $search,
        'agency_id' => $agency_id,
        'owner_id' => $owner_id,
        'status' => $status,
    ]));
@endphp

<div
    class="agency-directory-digierp mx-auto max-w-[88rem] space-y-6"
    style="scroll-margin-top: var(--app-shell-header-height, 5rem);"
>
    @include('adminuser::livewire.partials.agencies-index-styles')

    <x-ui.page-hero
        :eyebrow="__('Super Admin')"
        :title="__('Agency Team Management')"
        :description="__('Manage teams across all agencies from one place.')"
        :count="$metrics['teams']"
        icon="fa-solid fa-people-group"
    >
        <x-slot:actions>
            <x-ui.button href="{{ route('admin-user-teams.export') }}?{{ $exportQuery }}" variant="outline">{{ __('Export CSV') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-hero>

    <x-ui.metric-strip :items="$metricCards" :show-icons="false" :show-progress="false" columns="md:grid-cols-3" />

    <div class="agency-directory-panel rounded-xl border" style="background: var(--theme-surface-base); border-color: var(--theme-border-color);">
        <div class="flex flex-col gap-4 border-b p-4 lg:flex-row lg:flex-wrap lg:items-end" style="border-color: var(--theme-border-color);">
            <div class="min-w-[12rem] flex-1">
                <x-ui.input
                    wire:model.live.debounce.300ms="search"
                    type="search"
                    :label="__('Search')"
                    :placeholder="__('Search agencies, teams or owners…')"
                />
            </div>
            <div class="w-full sm:w-48">
                <label class="mb-1 block text-xs font-semibold uppercase tracking-wide" style="color: var(--theme-muted-text-color);">{{ __('Agency') }}</label>
                <select wire:model="agency_id" class="w-full rounded-lg border px-3 py-2 text-sm" style="border-color: var(--theme-border-color); background: var(--theme-surface-base); color: var(--theme-header-text-color);">
                    <option value="">{{ __('All agencies') }}</option>
                    @foreach ($agencyOptions as $agency)
                        <option value="{{ $agency->id }}">{{ $agency->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-full sm:w-48">
                <label class="mb-1 block text-xs font-semibold uppercase tracking-wide" style="color: var(--theme-muted-text-color);">{{ __('Owner') }}</label>
                <select wire:model="owner_id" class="w-full rounded-lg border px-3 py-2 text-sm" style="border-color: var(--theme-border-color); background: var(--theme-surface-base); color: var(--theme-header-text-color);">
                    <option value="">{{ __('All owners') }}</option>
                    @foreach ($ownerOptions as $owner)
                        <option value="{{ $owner->id }}">{{ $owner->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-full sm:w-44">
                <label class="mb-1 block text-xs font-semibold uppercase tracking-wide" style="color: var(--theme-muted-text-color);">{{ __('Status') }}</label>
                <select wire:model="status" class="w-full rounded-lg border px-3 py-2 text-sm" style="border-color: var(--theme-border-color); background: var(--theme-surface-base); color: var(--theme-header-text-color);">
                    @foreach ($statusOptions as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex flex-wrap items-end gap-2 pb-0.5">
                <x-ui.button type="button" variant="outline" wire:click="resetFilters">{{ __('Reset') }}</x-ui.button>
                <x-ui.button type="button" wire:click="applyFilters">{{ __('Apply filters') }}</x-ui.button>
            </div>
        </div>

        <div class="relative overflow-x-auto" wire:loading.class="opacity-60" wire:target="openTeamDetails, openTeamEdit">
            <div wire:loading.flex wire:target="openTeamDetails, openTeamEdit" class="absolute inset-0 z-10 hidden items-center justify-center bg-white/40 dark:bg-slate-900/40">
                <p class="text-sm font-medium" style="color: var(--theme-muted-text-color);">{{ __('Loading teams…') }}</p>
            </div>

            <table class="min-w-[56rem] w-full text-left text-sm">
                <thead class="text-xs font-semibold uppercase tracking-wide" style="color: var(--theme-muted-text-color); background: color-mix(in srgb, var(--theme-border-color) 25%, transparent);">
                    <tr>
                        <th class="px-4 py-3">{{ __('Team') }}</th>
                        <th class="px-4 py-3">{{ __('Owner') }}</th>
                        <th class="px-4 py-3">{{ __('Members') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3 text-right">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        @php
                            $team = $row['team'];
                            $owner = $team->owner;
                            $initials = $owner?->name
                                ? collect(explode(' ', trim($owner->name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('')
                                : '?';
                        @endphp
                        <tr class="border-t transition hover:bg-slate-50/80 dark:hover:bg-slate-800/40" style="border-color: var(--theme-border-color);">
                            <td class="px-4 py-3">
                                <p class="font-semibold" style="color: var(--theme-header-text-color);">{{ $team->name }}</p>
                                <p class="text-xs" style="color: var(--theme-muted-text-color);">
                                    {{ $team->created_at ? __('Created :date', ['date' => $team->created_at->format('M j, Y')]) : '—' }}
                                </p>
                            </td>
                            <td class="px-4 py-3">
                                @if ($owner)
                                    <div class="flex items-center gap-2">
                                        <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-semibold text-white" style="background: #7c3aed;">{{ $initials }}</span>
                                        <div class="min-w-0">
                                            <p class="truncate font-medium" style="color: var(--theme-header-text-color);">{{ $owner->name }}</p>
                                            <p class="truncate text-xs" style="color: var(--theme-muted-text-color);">{{ $owner->email }}</p>
                                        </div>
                                    </div>
                                @else
                                    <span style="color: var(--theme-muted-text-color);">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center gap-1.5 text-sm font-medium" style="color: var(--theme-header-text-color);">
                                    <i class="fa-solid fa-user text-xs" style="color: var(--theme-muted-text-color);"></i>
                                    {{ number_format((int) $team->members_count) }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <x-ui.badge :variant="$row['status']['variant'] ?? 'neutral'">{{ $row['status']['label'] ?? '' }}</x-ui.badge>
                            </td>
                            <td class="relative px-4 py-3 text-right" wire:click.stop>
                                <div class="agency-actions inline-flex items-center justify-end gap-1">
                                    <x-adminuser::agency-icon-action
                                        type="button"
                                        icon="fa-solid fa-circle-info"
                                        tone="orange"
                                        :title="__('View details')"
                                        :aria-label="__('View details')"
                                        wire:click.stop="openTeamDetails({{ $team->id }})"
                                    />
                                    <x-adminuser::agency-icon-action
                                        type="button"
                                        icon="fa-solid fa-pen-to-square"
                                        tone="blue"
                                        :title="__('Edit team')"
                                        :aria-label="__('Edit team')"
                                        wire:click.stop="openTeamEdit({{ $team->id }})"
                                    />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center">
                                <x-ui.empty icon="fa-solid fa-people-group" :title="__('No teams match these filters.')" :description="__('Clear filters or create teams from an agency workspace.')" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($teams->hasPages())
            <div class="flex flex-col gap-3 border-t px-4 py-3 sm:flex-row sm:items-center sm:justify-between" style="border-color: var(--theme-border-color);">
                <p class="text-sm" style="color: var(--theme-muted-text-color);">
                    {{ __('Showing :from to :to of :total teams', [
                        'from' => $teams->firstItem() ?? 0,
                        'to' => $teams->lastItem() ?? 0,
                        'total' => $teams->total(),
                    ]) }}
                </p>
                <div>{{ $teams->links() }}</div>
            </div>
        @endif
    </div>

    @include('adminuser::livewire.partials.teams-details-modal')
    @include('adminuser::livewire.partials.teams-edit-modal')
</div>