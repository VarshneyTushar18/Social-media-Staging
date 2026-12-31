@php
    use Illuminate\Support\Str;
    use Modules\AppTeams\Support\TeamWorkspaceAccess;

    $teamsList = $accessibleTeams ?? collect();
    $directoryUser = $user ?? auth()->user();
    $workspaceAdmin = (bool) ($isWorkspaceAdmin ?? false);
    $selectedTeamId = (int) (($teamModel ?? $team ?? null)?->id ?? 0);
    $embedded = (bool) ($teamsDirectoryEmbedded ?? false);
    $memberPortal = (bool) ($teamsDirectoryMemberPortal ?? false);
@endphp

@if ($teamsList->isNotEmpty())
    @unless ($embedded)
        <section
            class="overflow-visible rounded-xl border"
            style="border-color: rgba(var(--theme-border-color-rgb), 0.68); background-color: color-mix(in srgb, var(--theme-surface-overlay) 98%, transparent);"
        >
    @endunless

        @if ($workspaceAdmin)
            <div class="flex items-center justify-end border-b px-3 py-1.5 sm:px-4" style="border-color: rgba(var(--theme-border-color-rgb), 0.55);">
                <p class="text-[11px] font-medium uppercase tracking-[0.14em]" style="color: var(--theme-muted-text-color);">{{ __('Workspace admin') }}</p>
            </div>
        @endif

        <ul class="divide-y" style="--tw-divide-opacity: 1; border-color: rgba(var(--theme-border-color-rgb), 0.45);">
            @foreach ($teamsList as $directoryTeam)
                @php
                    $owner = $directoryTeam->owner;
                    $isSelected = $selectedTeamId > 0 && $selectedTeamId === (int) $directoryTeam->id;
                    $canManageSettings = TeamWorkspaceAccess::userCanManageTeamSettings($directoryUser, $directoryTeam);
                    $canManageMembersAction = TeamWorkspaceAccess::hasPermission($directoryUser, 'member.manage', $directoryTeam);
                    $canDelete = TeamWorkspaceAccess::userCanDeleteTeam($directoryUser, $directoryTeam);
                    $teamSubtitle = filled($directoryTeam->description)
                        ? $directoryTeam->description
                        : ($owner?->name
                            ? __('Default team for :name', ['name' => $owner->name])
                            : __('Team workspace'));
                    $ownerInitials = strtoupper(collect(preg_split('/\s+/', trim((string) ($owner?->name ?? '')) ?: '?'))
                        ->filter()
                        ->take(2)
                        ->map(fn (string $part) => Str::substr($part, 0, 1))
                        ->join('') ?: '?');
                    $teamStatus = strtolower(trim((string) ($directoryTeam->status ?? 'active')));
                    $showStatusBadge = $teamStatus !== '' && $teamStatus !== 'active';
                @endphp
                <li wire:key="teams-directory-{{ $directoryTeam->id }}" class="relative">
                    <div
                        class="group flex min-h-12 flex-wrap items-center gap-2 px-3 py-2 sm:min-h-[3.25rem] sm:flex-nowrap sm:gap-3 sm:px-4"
                        style="{{ $isSelected ? 'background-color: rgba(var(--theme-accent-rgb), 0.07); box-shadow: inset 3px 0 0 var(--theme-accent);' : '' }}"
                    >
                        <a
                            href="{{ route('portal.teams', ['team' => $directoryTeam->id]) }}"
                            wire:navigate
                            class="flex min-w-0 flex-1 items-center gap-2 no-underline sm:gap-3"
                        >
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm leading-snug" style="color: var(--theme-header-text-color);">
                                    <span class="font-semibold">{{ $directoryTeam->name }}</span>
                                    <span class="mx-1 font-normal opacity-40" aria-hidden="true">·</span>
                                    <span class="font-normal" style="color: var(--theme-muted-text-color);">{{ $teamSubtitle }}</span>
                                </p>
                            </div>
                        </a>

                        <div
                            @class([
                                'flex min-w-0 items-center gap-2 shrink-0',
                                'sm:w-[9.5rem]' => true,
                            ])
                            title="{{ $owner?->email ?: '' }}"
                        >
                            <span
                                class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-[10px] font-semibold uppercase"
                                style="background-color: rgba(var(--theme-accent-rgb), 0.12); color: var(--theme-header-text-color);"
                            >
                                {{ $ownerInitials }}
                            </span>
                            <span class="truncate text-xs font-medium" style="color: var(--theme-header-text-color);">{{ $owner?->name ?: __('Unknown') }}</span>
                        </div>

                        <div class="w-8 shrink-0 text-right tabular-nums sm:w-12">
                            <span class="text-xs font-semibold" style="color: var(--theme-muted-text-color);" title="{{ __('Members') }}">{{ number_format((int) ($directoryTeam->members_count ?? ($directoryTeam->members?->count() ?? 0))) }}</span>
                        </div>

                        @if ($showStatusBadge)
                            <div class="shrink-0">
                                <span
                                    class="inline-flex items-center rounded-full border px-2 py-0.5 text-[10px] font-semibold uppercase tracking-[0.1em]"
                                    style="border-color: rgba(var(--theme-border-color-rgb), 0.65); background-color: color-mix(in srgb, var(--theme-surface-base) 90%, transparent); color: var(--theme-muted-text-color);"
                                >
                                    {{ str($teamStatus)->headline() }}
                                </span>
                            </div>
                        @endif

                        @php
                            $showDirectoryActions = ! ($memberPortal && $isSelected)
                                || ($memberPortal && $isSelected && $canManageSettings);
                        @endphp
                        @if ($showDirectoryActions)
                        <div class="relative z-30 ml-auto shrink-0 sm:ml-0" wire:key="teams-directory-actions-{{ $directoryTeam->id }}">
                            @php
                                $dropdownPosition = ($memberPortal || ! ($loop->last && $embedded))
                                    ? 'below'
                                    : 'above';
                            @endphp
                            <x-ui.dropdown-menu align="right" width="auto" :position="$dropdownPosition" class="min-w-[11rem]">
                                <x-slot:trigger>
                                    <x-ui.button type="button" variant="outline" size="sm" class="pointer-events-none !px-2.5 !py-1.5">
                                        <span class="sr-only sm:not-sr-only">{{ __('Actions') }}</span>
                                        <i class="fa-solid fa-ellipsis-vertical text-xs sm:ml-1"></i>
                                    </x-ui.button>
                                </x-slot:trigger>

                                @if ($memberPortal && $isSelected)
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
                                @else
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
                                @endif
                                @if ($canDelete)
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
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>

    @unless ($embedded)
        </section>
    @endunless

    @include('appteams::partials.teams-directory-members-modal')
    @include('appteams::partials.teams-directory-edit-modal')
    @include('appteams::partials.teams-directory-delete-modal')
@endif