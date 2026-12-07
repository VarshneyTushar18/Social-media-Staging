@php
    use Modules\AppTeams\Support\OwnedTeamService;
    use Modules\AppTeams\Support\TeamWorkspaceAccess;

    $teamsList = $accessibleTeams ?? collect();
    $ownedTeamService = app(OwnedTeamService::class);
    $directoryUser = $user ?? auth()->user();
    $workspaceAdmin = (bool) ($isWorkspaceAdmin ?? $directoryUser?->isSuperAdmin());
@endphp

@if ($teamsList->isNotEmpty())
    <section class="overflow-hidden rounded-[1.25rem] border" style="border-color: rgba(var(--theme-border-color-rgb), 0.68); background-color: color-mix(in srgb, var(--theme-surface-overlay) 98%, transparent);">
        <div class="flex flex-col gap-3 border-b px-5 py-5 sm:flex-row sm:items-start sm:justify-between sm:px-6" style="border-color: rgba(var(--theme-border-color-rgb), 0.68);">
            <div>
                <h2 class="text-lg font-semibold tracking-[-0.02em] sm:text-xl" style="color: var(--theme-header-text-color);">{{ __('Your Teams') }}</h2>
                <p class="mt-1.5 text-sm" style="color: var(--theme-muted-text-color);">
                    {{ trans_choice(':count team in your workspace|:count teams in your workspace', $teamsList->count(), ['count' => number_format($teamsList->count())]) }}
                </p>
            </div>
            @if ($workspaceAdmin)
                <p class="text-sm font-medium sm:pt-1" style="color: var(--theme-muted-text-color);">{{ __('Workspace admin') }}</p>
            @endif
        </div>

        <div class="overflow-x-auto">
            <x-ui.table class="min-w-[52rem] rounded-none border-0 shadow-none">
                <x-ui.table-head>
                    <x-ui.table-cell head>{{ __('Team name') }}</x-ui.table-cell>
                    <x-ui.table-cell head>{{ __('Owner') }}</x-ui.table-cell>
                    <x-ui.table-cell head>{{ __('Members') }}</x-ui.table-cell>
                    <x-ui.table-cell head>{{ __('Status') }}</x-ui.table-cell>
                    <x-ui.table-cell head class="text-right">{{ __('Actions') }}</x-ui.table-cell>
                </x-ui.table-head>
                <x-ui.table-body>
                    @foreach ($teamsList as $directoryTeam)
                        @php
                            $owner = $directoryTeam->owner;
                            $canManageSettings = TeamWorkspaceAccess::userCanManageTeamSettings($directoryUser, $directoryTeam);
                            $canDelete = TeamWorkspaceAccess::userCanDeleteTeam($directoryUser, $directoryTeam);
                            $isDefaultOwnedTeam = $ownedTeamService->isDefaultOwnedTeam($directoryTeam);
                            $isTeamOwner = (int) $directoryTeam->owner_user_id === (int) $directoryUser->id;
                            $showDeleteAction = $canDelete || ($isTeamOwner && $isDefaultOwnedTeam);
                            $teamSubtitle = filled($directoryTeam->description)
                                ? $directoryTeam->description
                                : ($owner?->name
                                    ? __('Default team for :name', ['name' => $owner->name])
                                    : __('Team workspace'));
                        @endphp
                        <x-ui.table-row wire:key="teams-directory-{{ $directoryTeam->id }}">
                            <x-ui.table-cell>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ $directoryTeam->name }}</p>
                                    <p class="mt-1 line-clamp-2 text-xs leading-5" style="color: var(--theme-muted-text-color);">{{ $teamSubtitle }}</p>
                                </div>
                            </x-ui.table-cell>
                            <x-ui.table-cell>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ $owner?->name ?: __('Unknown') }}</p>
                                    @if ($owner?->email)
                                        <p class="mt-0.5 truncate text-xs" style="color: var(--theme-muted-text-color);">{{ $owner->email }}</p>
                                    @endif
                                </div>
                            </x-ui.table-cell>
                            <x-ui.table-cell>
                                <span class="text-sm font-semibold tabular-nums" style="color: var(--theme-header-text-color);">{{ number_format((int) ($directoryTeam->members_count ?? 0)) }}</span>
                            </x-ui.table-cell>
                            <x-ui.table-cell>
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[11px] font-semibold uppercase tracking-[0.12em]"
                                    style="border-color: rgba(34, 197, 94, 0.35); background-color: rgba(34, 197, 94, 0.12); color: rgb(74, 222, 128);"
                                >
                                    <span class="h-1.5 w-1.5 rounded-full" style="background-color: rgb(74, 222, 128);"></span>
                                    {{ __('Active') }}
                                </span>
                            </x-ui.table-cell>
                            <x-ui.table-cell>
                                <div class="flex justify-end">
                                    <x-ui.dropdown-menu align="right" width="auto" class="min-w-[11rem]">
                                        <x-slot:trigger>
                                            <x-ui.button type="button" variant="outline" size="sm">
                                                {{ __('Actions') }}
                                                <i class="fa-solid fa-chevron-down text-[10px]"></i>
                                            </x-ui.button>
                                        </x-slot:trigger>

                                        <x-ui.dropdown-menu-item
                                            icon="fa-solid fa-users"
                                            :close="false"
                                            wire:click="openDirectoryMembers({{ $directoryTeam->id }})"
                                            x-on:click="open = false"
                                        >
                                            {{ __('Members') }}
                                        </x-ui.dropdown-menu-item>
                                        @if ($canManageSettings)
                                            <x-ui.dropdown-menu-item
                                                icon="fa-solid fa-pen-to-square"
                                                :close="false"
                                                wire:click="openDirectoryEdit({{ $directoryTeam->id }})"
                                                x-on:click="open = false"
                                            >
                                                {{ __('Edit') }}
                                            </x-ui.dropdown-menu-item>
                                        @endif
                                        @if ($showDeleteAction)
                                            <x-ui.dropdown-menu-divider />
                                            <x-ui.dropdown-menu-item
                                                icon="fa-solid fa-trash-can"
                                                variant="danger"
                                                :close="false"
                                                wire:click="openDirectoryDelete({{ $directoryTeam->id }})"
                                                x-on:click="open = false"
                                            >
                                                {{ __('Delete') }}
                                            </x-ui.dropdown-menu-item>
                                        @endif
                                    </x-ui.dropdown-menu>
                                </div>
                            </x-ui.table-cell>
                        </x-ui.table-row>
                    @endforeach
                </x-ui.table-body>
            </x-ui.table>
        </div>

    </section>

    @include('appteams::partials.teams-directory-members-modal')
    @include('appteams::partials.teams-directory-edit-modal')
    @include('appteams::partials.teams-directory-delete-modal')
@endif