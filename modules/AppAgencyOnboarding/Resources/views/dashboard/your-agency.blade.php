@php
    $teams = $directory['teams'] ?? [];
    $projects = $directory['projects'] ?? [];
    $members = $directory['members'] ?? [];
    $pendingCreditRequestsCount = (int) ($directory['pending_credit_requests_count'] ?? 0);

    $typeBadgeDefaultStyle = 'border-color: rgba(var(--theme-success-color-rgb),0.38); background: rgba(var(--theme-success-color-rgb),0.14); color: var(--theme-success-color);';
    $typeBadgeCustomStyle = 'border-color: rgba(129,140,248,0.45); background: rgba(99,102,241,0.16); color: rgb(165,180,252);';

    $actionOpenStyle = 'border-color: rgba(var(--theme-accent-rgb),0.45); background: rgba(var(--theme-accent-rgb),0.14); color: var(--theme-accent);';
    $actionDeleteStyle = 'border-color: rgba(248,113,113,0.45); background: rgba(239,68,68,0.14); color: rgb(248,113,113);';
    $actionApproveStyle = 'border-color: rgba(var(--theme-success-color-rgb),0.45); background: rgba(var(--theme-success-color-rgb),0.14); color: var(--theme-success-color);';
    $actionLockStyle = 'border-color: rgba(var(--theme-warning-color-rgb),0.45); background: rgba(var(--theme-warning-color-rgb),0.14); color: var(--theme-warning-color);';

    $roleOwnerStyle = 'border-color: rgba(var(--theme-warning-color-rgb),0.38); background: rgba(var(--theme-warning-color-rgb),0.12); color: var(--theme-warning-color);';
    $roleMemberStyle = 'border-color: rgba(56,189,248,0.4); background: rgba(14,165,233,0.14); color: rgb(125,211,252);';
@endphp

<section
    class="min-w-0 max-w-full overflow-hidden rounded-[1.55rem] border p-4 sm:p-5 xl:p-6"
    style="border-color: rgba(var(--theme-border-color-rgb),0.55); background: var(--theme-card-background); box-shadow: 0 22px 50px -44px rgba(15,23,42,0.14);"
    x-data="{
        tab: 'members',
        query: '',
        profileOpen: false,
        memberProfile: null,
        openMemberProfile(profile) {
            this.memberProfile = profile;
            this.profileOpen = true;
            window.uiOverlayBackgroundScroll?.sync(true);
        },
        closeMemberProfile() {
            this.profileOpen = false;
            this.memberProfile = null;
            window.uiOverlayBackgroundScroll?.sync(false);
        },
        matchesRow(el) {
            const needle = this.query.trim().toLowerCase();
            if (needle === '') {
                return true;
            }

            const haystack = (el?.dataset?.search || '').toLowerCase();

            return haystack.includes(needle);
        },
    }"
>
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <h2 class="text-base font-semibold tracking-[-0.02em] sm:text-lg" style="color: var(--theme-header-text-color);">{{ __('Your agency') }}</h2>
            @if ($pendingCreditRequestsCount > 0)
                <p class="mt-1 text-sm" style="color: var(--theme-warning-color);">
                    {{ trans_choice(':count pending credit request|:count pending credit requests', $pendingCreditRequestsCount, ['count' => number_format($pendingCreditRequestsCount)]) }}
                </p>
            @endif
        </div>

        <div class="inline-flex w-full rounded-full border p-1 text-sm font-medium sm:w-auto" style="border-color: rgba(var(--theme-border-color-rgb),0.55); background: color-mix(in srgb, var(--theme-surface-overlay) 90%, transparent);">
            <button type="button" class="inline-flex min-h-11 flex-1 items-center justify-center rounded-full px-4 py-2 transition sm:flex-none" :class="tab === 'teams' ? 'shadow-sm' : ''" :style="tab === 'teams' ? 'background: var(--theme-card-background); color: var(--theme-header-text-color);' : 'color: var(--theme-muted-text-color);'" x-on:click="tab = 'teams'">{{ __('Teams') }}</button>
            <button type="button" class="inline-flex min-h-11 flex-1 items-center justify-center rounded-full px-4 py-2 transition sm:flex-none" :class="tab === 'projects' ? 'shadow-sm' : ''" :style="tab === 'projects' ? 'background: var(--theme-card-background); color: var(--theme-header-text-color);' : 'color: var(--theme-muted-text-color);'" x-on:click="tab = 'projects'">{{ __('Projects') }}</button>
            <button type="button" class="inline-flex min-h-11 flex-1 items-center justify-center rounded-full px-4 py-2 transition sm:flex-none" :class="tab === 'members' ? 'shadow-sm' : ''" :style="tab === 'members' ? 'background: var(--theme-card-background); color: var(--theme-header-text-color);' : 'color: var(--theme-muted-text-color);'" x-on:click="tab = 'members'">{{ __('Members') }}</button>
        </div>
    </div>

    <div class="mt-5">
        <label class="relative block min-w-0">
            <span class="sr-only">{{ __('Search teams, projects or people') }}</span>
            <i class="fa-solid fa-magnifying-glass pointer-events-none absolute text-sm" style="left: 1rem; top: 50%; transform: translateY(-50%); color: var(--theme-muted-text-color);"></i>
            <input
                type="search"
                x-model="query"
                placeholder="{{ __('Search teams, projects or people') }}"
                class="w-full rounded-xl border text-sm outline-none ring-0"
                style="padding: 0.7rem 1rem 0.7rem 2.5rem; border-color: rgba(var(--theme-border-color-rgb),0.55); background: color-mix(in srgb, var(--theme-surface-overlay) 92%, transparent); color: var(--theme-header-text-color);"
            />
        </label>
    </div>

    <div class="mt-5 -mx-1 max-w-full overflow-x-auto overscroll-x-contain px-1" x-show="tab === 'teams'" x-cloak>
        <x-ui.table class="workspace-agency-table min-w-[52rem] rounded-[1.1rem] border shadow-none" style="border-color: rgba(var(--theme-border-color-rgb),0.45); background: color-mix(in srgb, var(--theme-surface-overlay) 92%, transparent);">
            <x-ui.table-head>
                <x-ui.table-cell head>{{ __('Team') }}</x-ui.table-cell>
                <x-ui.table-cell head>{{ __('Type') }}</x-ui.table-cell>
                <x-ui.table-cell head>{{ __('Members') }}</x-ui.table-cell>
                <x-ui.table-cell head>{{ __('Projects') }}</x-ui.table-cell>
                <x-ui.table-cell head>{{ __('Lead') }}</x-ui.table-cell>
                <x-ui.table-cell head class="text-right">{{ __('Actions') }}</x-ui.table-cell>
            </x-ui.table-head>
            <x-ui.table-body>
                @forelse ($teams as $team)
                    <x-ui.table-row data-search="{{ $team['search_blob'] ?? '' }}" x-show="matchesRow($el)">
                        <x-ui.table-cell>
                            <a href="{{ $team['url'] }}" class="flex min-w-0 items-center gap-3" wire:navigate>
                                <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-xs font-semibold" style="background: rgba(var(--theme-accent-rgb),0.12); color: var(--theme-accent);">{{ $team['initial'] }}</span>
                                <span class="truncate font-semibold" style="color: var(--theme-header-text-color);">{{ $team['name'] }}</span>
                            </a>
                        </x-ui.table-cell>
                        <x-ui.table-cell>
                            <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-semibold" style="{{ ($team['is_default'] ?? false) ? $typeBadgeDefaultStyle : $typeBadgeCustomStyle }}">{{ $team['type_label'] }}</span>
                        </x-ui.table-cell>
                        <x-ui.table-cell>{{ number_format((int) $team['members_count']) }}</x-ui.table-cell>
                        <x-ui.table-cell>{{ number_format((int) $team['projects_count']) }}</x-ui.table-cell>
                        <x-ui.table-cell>{{ $team['lead_name'] }}</x-ui.table-cell>
                        <x-ui.table-cell class="text-right">
                            <div class="inline-flex items-center justify-end gap-2">
                                @if ($team['can_delete'] && Route::has('portal.teams.owned.destroy'))
                                    <form method="post" action="{{ route('portal.teams.owned.destroy') }}" class="inline-flex" onsubmit="return confirm(@js(__('Delete this team?')))">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="team_id" value="{{ $team['id'] }}">
                                        <button type="submit" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border transition hover:brightness-110" style="{{ $actionDeleteStyle }}" title="{{ __('Delete team') }}">
                                            <i class="fa-solid fa-trash-can text-xs"></i>
                                        </button>
                                    </form>
                                @elseif ($team['is_default'])
                                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg border" style="{{ $actionLockStyle }}" title="{{ __('Protected team') }}">
                                        <i class="fa-solid fa-lock text-xs"></i>
                                    </span>
                                @endif
                            </div>
                        </x-ui.table-cell>
                    </x-ui.table-row>
                @empty
                    <x-ui.table-row>
                        <x-ui.table-cell colspan="6" class="py-10 text-center text-sm" style="color: var(--theme-muted-text-color);">{{ __('No teams yet.') }}</x-ui.table-cell>
                    </x-ui.table-row>
                @endforelse
            </x-ui.table-body>
        </x-ui.table>
    </div>

    <div class="mt-5 -mx-1 max-w-full overflow-x-auto overscroll-x-contain px-1" x-show="tab === 'projects'" x-cloak>
        <x-ui.table class="workspace-agency-table min-w-[52rem] rounded-[1.1rem] border shadow-none" style="border-color: rgba(var(--theme-border-color-rgb),0.45); background: color-mix(in srgb, var(--theme-surface-overlay) 92%, transparent);">
            <x-ui.table-head>
                <x-ui.table-cell head>{{ __('Project') }}</x-ui.table-cell>
                <x-ui.table-cell head>{{ __('Type') }}</x-ui.table-cell>
                <x-ui.table-cell head>{{ __('Category') }}</x-ui.table-cell>
                <x-ui.table-cell head>{{ __('Teams') }}</x-ui.table-cell>
                <x-ui.table-cell head>{{ __('Members') }}</x-ui.table-cell>
                <x-ui.table-cell head class="text-right">{{ __('Actions') }}</x-ui.table-cell>
            </x-ui.table-head>
            <x-ui.table-body>
                @forelse ($projects as $project)
                    <x-ui.table-row data-search="{{ $project['search_blob'] ?? '' }}" x-show="matchesRow($el)">
                        <x-ui.table-cell>
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-xs font-semibold" style="background: rgba(var(--theme-accent-rgb),0.12); color: var(--theme-accent);">{{ $project['initial'] }}</span>
                                <span class="truncate font-semibold" style="color: var(--theme-header-text-color);">{{ $project['name'] }}</span>
                            </div>
                        </x-ui.table-cell>
                        <x-ui.table-cell>
                            <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-semibold" style="{{ ($project['is_default'] ?? false) ? $typeBadgeDefaultStyle : $typeBadgeCustomStyle }}">{{ $project['type_label'] }}</span>
                        </x-ui.table-cell>
                        <x-ui.table-cell>{{ $project['category'] }}</x-ui.table-cell>
                        <x-ui.table-cell>{{ number_format((int) $project['teams_count']) }}</x-ui.table-cell>
                        <x-ui.table-cell>{{ number_format((int) $project['members_count']) }}</x-ui.table-cell>
                        <x-ui.table-cell class="text-right">
                            <div class="inline-flex items-center justify-end gap-2">
                                @if (Route::has('portal.projects.switch'))
                                    <form method="post" action="{{ route('portal.projects.switch') }}" class="inline-flex">
                                        @csrf
                                        <input type="hidden" name="project_id" value="{{ $project['id'] }}">
                                        <button type="submit" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border transition hover:brightness-110" style="{{ $actionOpenStyle }}" title="{{ __('Open project') }}">
                                            <i class="fa-solid fa-arrow-up-right-from-square text-xs"></i>
                                        </button>
                                    </form>
                                @else
                                    <a href="{{ $project['open_url'] }}" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border transition hover:brightness-110" style="{{ $actionOpenStyle }}" wire:navigate title="{{ __('Open project') }}">
                                        <i class="fa-solid fa-arrow-up-right-from-square text-xs"></i>
                                    </a>
                                @endif
                                @if ($project['can_delete'] && Route::has('portal.projects.destroy'))
                                    <form method="post" action="{{ route('portal.projects.destroy') }}" class="inline-flex" onsubmit="return confirm(@js(__('Delete this project?')))">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="project_id" value="{{ $project['id'] }}">
                                        <button type="submit" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border transition hover:brightness-110" style="{{ $actionDeleteStyle }}" title="{{ __('Delete project') }}">
                                            <i class="fa-solid fa-trash-can text-xs"></i>
                                        </button>
                                    </form>
                                @elseif ($project['is_default'])
                                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg border" style="{{ $actionLockStyle }}" title="{{ __('Protected project') }}">
                                        <i class="fa-solid fa-lock text-xs"></i>
                                    </span>
                                @endif
                            </div>
                        </x-ui.table-cell>
                    </x-ui.table-row>
                @empty
                    <x-ui.table-row>
                        <x-ui.table-cell colspan="6" class="py-10 text-center text-sm" style="color: var(--theme-muted-text-color);">{{ __('No projects yet.') }}</x-ui.table-cell>
                    </x-ui.table-row>
                @endforelse
            </x-ui.table-body>
        </x-ui.table>
    </div>

    <div class="mt-5 -mx-1 max-w-full overflow-x-auto overscroll-x-contain px-1" x-show="tab === 'members'" x-cloak>
        <x-ui.table class="workspace-agency-table min-w-[52rem] rounded-[1.1rem] border shadow-none" style="border-color: rgba(var(--theme-border-color-rgb),0.45); background: color-mix(in srgb, var(--theme-surface-overlay) 92%, transparent);">
            <x-ui.table-head>
                <x-ui.table-cell head>{{ __('Member') }}</x-ui.table-cell>
                <x-ui.table-cell head>{{ __('Role') }}</x-ui.table-cell>
                <x-ui.table-cell head>{{ __('Teams') }}</x-ui.table-cell>
                <x-ui.table-cell head>{{ __('Credits') }}</x-ui.table-cell>
                <x-ui.table-cell head>{{ __('Status') }}</x-ui.table-cell>
                <x-ui.table-cell head class="text-right">{{ __('Actions') }}</x-ui.table-cell>
            </x-ui.table-head>
            <x-ui.table-body>
                @forelse ($members as $member)
                    <x-ui.table-row data-search="{{ $member['search_blob'] ?? '' }}" x-show="matchesRow($el)">
                        <x-ui.table-cell>
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-full text-xs font-semibold" style="background: rgba(var(--theme-accent-rgb),0.12); color: var(--theme-accent);">
                                    @if (! empty($member['avatar']['avatar_url']))
                                        <img src="{{ $member['avatar']['avatar_url'] }}" alt="{{ $member['name'] }}" class="h-full w-full object-cover" />
                                    @else
                                        {{ $member['avatar']['initials'] }}
                                    @endif
                                </span>
                                <div class="min-w-0">
                                    <span class="block truncate font-semibold" style="color: var(--theme-header-text-color);">{{ $member['name'] }}</span>
                                    @if (filled($member['pending_credit_request_hint'] ?? null))
                                        <span class="mt-0.5 block truncate text-xs font-medium" style="color: var(--theme-warning-color);">{{ $member['pending_credit_request_hint'] }}</span>
                                    @endif
                                </div>
                            </div>
                        </x-ui.table-cell>
                        <x-ui.table-cell>
                            <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-semibold" style="{{ ($member['is_owner'] ?? false) ? $roleOwnerStyle : $roleMemberStyle }}">{{ $member['role_label'] }}</span>
                        </x-ui.table-cell>
                        <x-ui.table-cell class="max-w-[16rem] truncate" title="{{ $member['teams_label'] }}">{{ $member['teams_label'] ?: __('—') }}</x-ui.table-cell>
                        <x-ui.table-cell>
                            <span class="text-sm font-medium tabular-nums" style="color: var(--theme-header-text-color);">
                                @if ($member['credits_unlimited'] ?? false)
                                    <span class="font-semibold">{{ number_format((int) ($member['credits_used'] ?? 0)) }}</span>
                                    <span class="text-xs font-normal" style="color: var(--theme-muted-text-color);"> / {{ __('Unlimited') }}</span>
                                @else
                                    <span class="font-semibold">{{ number_format((int) ($member['credits_used'] ?? 0)) }}</span>
                                    <span style="color: var(--theme-muted-text-color);"> / {{ number_format((int) ($member['credits_limit'] ?? 0)) }}</span>
                                @endif
                            </span>
                        </x-ui.table-cell>
                        <x-ui.table-cell>
                            <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[11px] font-semibold uppercase tracking-[0.1em]" style="border-color: rgba(var(--theme-success-color-rgb),0.25); background: rgba(var(--theme-success-color-rgb),0.1); color: var(--theme-success-color);">
                                <span class="h-1.5 w-1.5 rounded-full" style="background: currentColor;"></span>
                                {{ $member['status_label'] }}
                            </span>
                        </x-ui.table-cell>
                        <x-ui.table-cell class="text-right align-middle">
                            <div class="inline-flex flex-nowrap items-center justify-end gap-2">
                                @if (($member['can_review_credit_request'] ?? false) && (int) ($member['pending_credit_request_id'] ?? 0) > 0)
                                    @if (Route::has('portal.credits.requests.approve'))
                                        <form method="post" action="{{ route('portal.credits.requests.approve', ['creditRequest' => (int) $member['pending_credit_request_id']]) }}" class="inline-flex shrink-0 items-center" data-navigate="false">
                                            @csrf
                                            <button type="submit" class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border transition hover:brightness-110" style="{{ $actionApproveStyle }}" title="{{ __('Approve credit request') }}">
                                                <i class="fa-solid fa-check text-xs"></i>
                                            </button>
                                        </form>
                                    @endif
                                    @if (Route::has('portal.credits.requests.reject'))
                                        <x-appagencyonboarding::agency-credit-request-reject-button
                                            :credit-request-id="(int) $member['pending_credit_request_id']"
                                            :member-name="$member['name'] ?? ''"
                                            :request-summary="$member['pending_credit_request_hint'] ?? ''"
                                        />
                                    @endif
                                @endif
                                <button
                                    type="button"
                                    class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border transition hover:brightness-110"
                                    style="{{ $actionOpenStyle }}"
                                    title="{{ __('View member') }}"
                                    x-on:click.stop="openMemberProfile(@js([
                                        'name' => $member['name'] ?? '',
                                        'context_label' => $member['context_label'] ?? '',
                                        'email' => $member['email'] ?? '',
                                        'status_label' => $member['status_label'] ?? __('Active'),
                                        'joined_label' => $member['joined_label'] ?? '—',
                                        'credits_unlimited' => (bool) ($member['credits_unlimited'] ?? false),
                                        'credits_given_formatted' => $member['credits_given_formatted'] ?? '',
                                        'credits_used_formatted' => $member['credits_used_formatted'] ?? '0',
                                        'credits_remaining_formatted' => $member['credits_remaining_formatted'] ?? '',
                                        'credits_progress' => (int) ($member['credits_progress'] ?? 0),
                                    ]))"
                                >
                                    <i class="fa-solid fa-eye text-xs"></i>
                                </button>
                                @if ($member['is_owner'] ?? false)
                                    <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border" style="{{ $actionLockStyle }}" title="{{ __('Workspace owner') }}">
                                        <i class="fa-solid fa-lock text-xs"></i>
                                    </span>
                                @elseif ($member['can_remove'] ?? false)
                                    <x-appagencyonboarding::agency-member-remove-button
                                        :member-id="(int) $member['id']"
                                        :member-name="$member['name'] ?? ''"
                                        :member-teams="$member['teams_label'] ?? ''"
                                    />
                                @endif
                            </div>
                        </x-ui.table-cell>
                    </x-ui.table-row>
                @empty
                    <x-ui.table-row>
                        <x-ui.table-cell colspan="6" class="py-10 text-center text-sm" style="color: var(--theme-muted-text-color);">{{ __('No members yet.') }}</x-ui.table-cell>
                    </x-ui.table-row>
                @endforelse
            </x-ui.table-body>
        </x-ui.table>
    </div>

    <x-appagencyonboarding::agency-member-profile-modal />
</section>