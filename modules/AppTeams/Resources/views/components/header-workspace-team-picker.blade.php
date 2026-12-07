@props([
    'teams',
    'currentTeam',
    'canCreateTeam' => false,
])

@php
    use Modules\AppTeams\Support\OwnedTeamService;
    use Modules\AppTeams\Support\TeamWorkspaceAccess;

    $teamsList = $teams ?? collect();
    $ownedTeamService = app(OwnedTeamService::class);
    $current = $currentTeam;
    $user = auth()->user();
    $otherTeams = $current
        ? $teamsList->filter(fn ($candidate) => (int) $candidate->id !== (int) $current->id)->values()
        : $teamsList;
    $canEditCurrent = $current && $user && TeamWorkspaceAccess::userCanManageTeamSettings($user, $current);
    $canDeleteCurrent = $current && $user && TeamWorkspaceAccess::userCanDeleteTeam($user, $current);
    $defaultDeleteBlocked = $current
        && $user
        && (int) $current->owner_user_id === (int) $user->id
        && $ownedTeamService->isDefaultOwnedTeam($current);
@endphp

@if ($current)
    <div
        class="relative hidden md:block"
        x-data="{
            open: false,
            teamId: @js((int) $current->id),
            teamName: @js($current->name),
        }"
        x-on:keydown.escape.window="open = false"
        @workspace-team-renamed.window="if ($event.detail?.id === teamId) { teamName = $event.detail.name; }"
    >
        <button
            type="button"
            class="flex h-11 w-[10.75rem] items-center gap-2.5 rounded-[0.75rem] border border-slate-200/90 px-3 shadow-[0_12px_24px_-20px_rgba(15,23,42,0.28)] transition hover:border-slate-300 hover:bg-slate-50 dark:border-slate-800 dark:hover:border-slate-700 dark:hover:bg-slate-900"
            style="background-color: rgba(var(--theme-header-surface-rgb), 0.9); border-color: var(--theme-shell-border-color);"
            x-bind:class="open ? 'border-slate-300 bg-slate-50 dark:border-slate-600 dark:bg-slate-900' : ''"
            x-on:click="open = !open"
            aria-haspopup="listbox"
            x-bind:aria-expanded="open"
        >
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-[0.65rem]" style="background-color: rgba(var(--theme-accent-rgb), 0.10); color: var(--theme-header-text-color);">
                <i class="fa-solid fa-user-group text-[13px]"></i>
            </span>
            <span class="min-w-0 flex-1 text-left">
                <span class="block text-[10px] font-semibold uppercase tracking-[0.18em]" style="color: var(--theme-muted-text-color);">{{ __('Team') }}</span>
                <span class="block truncate text-sm font-semibold" style="color: var(--theme-header-text-color);" x-bind:title="teamName" x-text="teamName"></span>
            </span>
            <i class="fa-solid fa-chevron-down shrink-0 text-[12px] transition-transform duration-150" style="color: var(--theme-muted-text-color);" x-bind:class="open ? '-rotate-180' : ''"></i>
        </button>

        <div
            x-cloak
            x-show="open"
            x-transition:enter="transition ease-out duration-160"
            x-transition:enter-start="opacity-0 translate-y-1"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-120"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 translate-y-1"
            x-on:click.outside="open = false"
            class="absolute right-0 top-[calc(100%+0.75rem)] z-[130] w-72 overflow-hidden rounded-[0.9rem] border border-slate-200/90 bg-white p-2 shadow-[0_28px_80px_-28px_rgba(15,23,42,0.32)] dark:border-slate-700 dark:bg-slate-900"
            style="border-color: var(--theme-shell-border-color);"
            role="listbox"
        >
            <div class="px-3 pb-2 pt-1">
                <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-slate-400">{{ __('Workspace team') }}</p>
            </div>

            @include('appteams::components.team-picker-current-row', [
                'team' => $current,
                'canEdit' => $canEditCurrent,
                'canDelete' => $canDeleteCurrent,
                'defaultDeleteBlocked' => $defaultDeleteBlocked,
            ])

            @foreach ($otherTeams as $workspaceTeam)
                <a
                    href="{{ route('portal.teams.switch', ['team' => $workspaceTeam->id, 'redirect' => request()->fullUrl()]) }}"
                    class="mb-0.5 flex items-center justify-between rounded-[0.7rem] px-3 py-2.5 text-sm font-medium text-slate-600 transition last:mb-0 hover:bg-slate-50 hover:text-slate-950 dark:text-slate-300 dark:hover:bg-slate-800/90 dark:hover:text-white"
                    x-on:click="open = false"
                >
                    <span class="flex min-w-0 items-center gap-2.5">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-[0.65rem] bg-slate-100 dark:bg-slate-800/80">
                            <i class="fa-solid fa-users-gear text-[13px]"></i>
                        </span>
                        <span class="min-w-0">
                            <span class="block truncate">{{ $workspaceTeam->name }}</span>
                            <span class="mt-1 block text-[11px] font-semibold uppercase tracking-[0.16em] opacity-70">{{ (int) $workspaceTeam->owner_user_id === (int) auth()->id() ? __('Owned') : __('Joined') }}</span>
                        </span>
                    </span>
                </a>
            @endforeach

            @if ($canCreateTeam)
                <div class="mt-1 border-t pt-1" style="border-color: var(--theme-shell-border-color);">
                    <a
                        href="{{ route('portal.teams') }}?open_create_team=1"
                        wire:navigate
                        class="flex w-full items-center gap-2.5 rounded-[0.7rem] px-3 py-2.5 text-sm font-semibold transition hover:bg-slate-50 dark:hover:bg-slate-800/90"
                        style="color: var(--theme-header-text-color);"
                        x-on:click="open = false"
                    >
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-[0.65rem] bg-slate-100 dark:bg-slate-800/80">
                            <i class="fa-solid fa-plus text-[13px]"></i>
                        </span>
                        {{ __('Create team') }}
                    </a>
                </div>
            @endif
        </div>
    </div>
@endif