@php
    use Illuminate\Support\Str;

    $currentMember = $team->members->firstWhere('id', $user->id);
    $memberAccessItems = $memberAccessItems ?? [];
    if ($memberAccessItems === [] && $currentMember) {
        $memberAccessItems = collect($memberPermissions[$currentMember->id] ?? [])
            ->map(fn (string $permissionKey): array => [
                'key' => $permissionKey,
                'label' => (string) ($teamPermissionLabels[$permissionKey] ?? str($permissionKey)->headline()),
            ])
            ->values()
            ->all();
    }
    $owner = $team->owner;
    $roleLabel = __(str(($currentMember->pivot->role ?? 'member'))->headline()->toString());
    $memberInitials = static function ($name): string {
        return strtoupper(collect(preg_split('/\s+/', trim((string) $name) ?: '?'))
            ->filter()
            ->take(2)
            ->map(fn (string $part) => Str::substr($part, 0, 1))
            ->join('') ?: '?');
    };
    $memberRoleLabel = static function ($member, $teamModel): string {
        if ((int) $teamModel->owner_user_id === (int) $member->id) {
            return __('Owner');
        }

        return __(str(($member->pivot->role ?? 'member'))->headline()->toString());
    };
@endphp

<div
    class="portal-member-teams space-y-5"
    x-data="{
        memberTab: 'profile',
        init() {
            const urlTab = new URL(window.location.href).searchParams.get('teams_tab');
            if (['profile', 'members', 'access'].includes(urlTab)) {
                this.memberTab = urlTab;
            }
        },
        setMemberTab(tab) {
            if (! ['profile', 'members', 'access'].includes(tab)) {
                tab = 'profile';
            }
            this.memberTab = tab;
            const url = new URL(window.location.href);
            if (tab === 'profile') {
                url.searchParams.delete('teams_tab');
            } else {
                url.searchParams.set('teams_tab', tab);
            }
            window.history.replaceState({}, '', url);
        }
    }"
    x-on:member-teams-tab.window="setMemberTab($event.detail)"
>
    <style>
        .portal-member-teams__card {
            overflow: hidden;
            border-radius: 1.55rem;
            border: 1px solid rgba(var(--theme-border-color-rgb), 0.55);
            background: var(--theme-card-background, color-mix(in srgb, var(--theme-surface-overlay) 98%, transparent));
            box-shadow: 0 22px 50px -44px rgba(15, 23, 42, 0.16);
        }

        .portal-member-teams__card--directory {
            overflow: visible;
        }

        .portal-member-teams__stat {
            border-radius: 1.15rem;
            border: 1px solid rgba(var(--theme-border-color-rgb), 0.48);
            background: color-mix(in srgb, var(--theme-surface-overlay) 92%, transparent);
            padding: 1rem 1.15rem;
        }

        .portal-member-teams__stat-label {
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--theme-muted-text-color);
        }

        .portal-member-teams__field-label {
            font-size: 0.8125rem;
            font-weight: 500;
            color: color-mix(in srgb, var(--theme-accent) 72%, var(--theme-muted-text-color));
        }

        .portal-member-teams__tab {
            border-radius: 9999px;
            border: 1px solid rgba(var(--theme-border-color-rgb), 0.65);
            background: transparent;
            color: var(--theme-header-text-color);
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
            font-weight: 600;
            transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        }

        .portal-member-teams__tab--active {
            border-color: transparent;
            background: color-mix(in srgb, var(--theme-accent) 82%, #fff 18%);
            color: #0f172a;
        }

        .portal-member-teams__panel {
            padding: 1.25rem 1.25rem 1.5rem;
        }

        @media (min-width: 640px) {
            .portal-member-teams__panel {
                padding: 1.5rem 1.5rem 1.75rem;
            }
        }

        .portal-member-teams__role-badge {
            display: inline-flex;
            flex-shrink: 0;
            align-items: center;
            border-radius: 0.5rem;
            padding: 0.25rem 0.65rem;
            font-size: 0.75rem;
            font-weight: 600;
            background-color: rgba(var(--theme-accent-rgb), 0.16);
            color: color-mix(in srgb, var(--theme-accent) 88%, #fff 12%);
        }

        .portal-member-teams__permission-tag {
            border-radius: 0.5rem;
            padding: 0.35rem 0.65rem;
            font-size: 0.75rem;
            font-weight: 600;
            background-color: rgba(var(--theme-accent-rgb), 0.12);
            color: var(--theme-header-text-color);
        }
    </style>

    <section class="portal-member-teams__card portal-member-teams__card--directory">
        @php($teamsDirectoryEmbedded = true)
        @php($teamsDirectoryMemberPortal = true)
        @include('appteams::partials.teams-directory')
    </section>

    <div class="grid gap-3 sm:grid-cols-3">
        @foreach ([
            ['label' => __('Members'), 'value' => number_format($memberCount)],
            ['label' => __('My role'), 'value' => $roleLabel],
            ['label' => __('Owner'), 'value' => (string) ($owner?->name ?: __('Unknown'))],
        ] as $stat)
            <div class="portal-member-teams__stat">
                <p class="portal-member-teams__stat-label">{{ $stat['label'] }}</p>
                <p class="mt-2 text-[1.65rem] font-semibold leading-none tracking-[-0.03em]" style="color: var(--theme-header-text-color);">{{ $stat['value'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="flex flex-wrap gap-2">
        <button type="button" class="portal-member-teams__tab" x-bind:class="memberTab === 'profile' ? 'portal-member-teams__tab--active' : ''" x-on:click="setMemberTab('profile')">{{ __('Team profile') }}</button>
        <button type="button" class="portal-member-teams__tab" x-bind:class="memberTab === 'members' ? 'portal-member-teams__tab--active' : ''" x-on:click="setMemberTab('members')">{{ __('Members') }}</button>
        <button type="button" class="portal-member-teams__tab" x-bind:class="memberTab === 'access' ? 'portal-member-teams__tab--active' : ''" x-on:click="setMemberTab('access')">{{ __('My access') }}</button>
    </div>

    <section class="portal-member-teams__card">
        <div x-show="memberTab === 'profile'" x-cloak class="portal-member-teams__panel">
            <p class="text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ __('Team profile') }}</p>
            <div class="mt-5 space-y-5">
                <div>
                    <p class="portal-member-teams__stat-label">{{ __('Team name') }}</p>
                    <p class="mt-1.5 text-sm font-medium" style="color: var(--theme-header-text-color);">{{ $team->name }}</p>
                </div>
                <div>
                    <p class="portal-member-teams__stat-label">{{ __('Description') }}</p>
                    <p class="mt-1.5 text-sm font-medium leading-6" style="color: var(--theme-header-text-color);">{{ $team->description ?: __('Default team for :name', ['name' => $owner?->name ?: __('workspace owner')]) }}</p>
                </div>
            </div>
            @include('appteams::partials.team-capabilities', [
                'teamCapabilityGroups' => $teamCapabilityGroups ?? [],
                'capabilityLayout' => 'grid',
                'capabilityPresentation' => 'member',
            ])
        </div>

        <div x-show="memberTab === 'members'" x-cloak class="portal-member-teams__panel">
            <p class="text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ __('Members') }}</p>
            <p class="mt-1 text-sm leading-6" style="color: var(--theme-muted-text-color);">{{ __('People currently active in this workspace.') }}</p>
            <div class="mt-5 divide-y" style="border-color: rgba(var(--theme-border-color-rgb), 0.4);">
                @foreach ($team->members as $member)
                    @php($isOwner = (int) $team->owner_user_id === (int) $member->id)
                    <div class="flex flex-col gap-3 py-4 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between" wire:key="member-workspace-member-{{ $member->id }}">
                        <div class="flex min-w-0 items-center gap-3">
                            <span
                                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-[11px] font-semibold uppercase"
                                style="background-color: rgba(var(--theme-accent-rgb), 0.14); color: var(--theme-header-text-color);"
                            >
                                {{ $memberInitials($member->name) }}
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold" style="color: var(--theme-header-text-color);">
                                    {{ $member->name }}
                                    @if ((int) $member->id === (int) $user->id)
                                        <span class="font-medium" style="color: var(--theme-muted-text-color);">{{ __('(You)') }}</span>
                                    @endif
                                </p>
                                <p class="mt-0.5 truncate text-sm" style="color: var(--theme-muted-text-color);">{{ '@'.$member->username }} | {{ $member->email }}</p>
                            </div>
                        </div>
                        <div class="flex shrink-0 flex-wrap items-center gap-2 sm:justify-end">
                            <span class="portal-member-teams__role-badge">{{ $memberRoleLabel($member, $team) }}</span>
                            @if (($canManageMembers ?? false) && ! $isOwner)
                                    <button
                                        type="button"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border transition hover:brightness-110"
                                        style="border-color: rgba(248,113,113,0.45); background: rgba(239,68,68,0.14); color: rgb(248,113,113);"
                                        title="{{ __('Remove member') }}"
                                        wire:click="removeMember({{ $member->id }})"
                                        wire:confirm="{{ __('Remove this member from the team?') }}"
                                    >
                                        <i class="fa-solid fa-trash-can text-xs"></i>
                                    </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div x-show="memberTab === 'access'" x-cloak class="portal-member-teams__panel">
            <p class="text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ __('My access') }}</p>
            <p class="mt-4 text-sm" style="color: var(--theme-muted-text-color);">
                {{ __('Role:') }}
                <span class="font-semibold" style="color: color-mix(in srgb, var(--theme-accent) 88%, #fff 12%);">{{ $roleLabel }}</span>
            </p>
            <div class="mt-6">
                <p class="text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ __('Permissions') }}</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    @forelse ($memberAccessItems as $accessItem)
                        <span class="portal-member-teams__permission-tag" wire:key="member-access-{{ $accessItem['key'] }}">
                            {{ $accessItem['label'] }}
                        </span>
                    @empty
                        <p class="text-sm" style="color: var(--theme-muted-text-color);">{{ __('No extra permissions assigned.') }}</p>
                    @endforelse
                </div>
            </div>
            @if ($workspaceAccounts->isNotEmpty())
                <div class="mt-6">
                    <p class="text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ __('Assigned accounts') }}</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @php($currentManagedAccounts = $workspaceAccounts->whereIn('id', $memberManagedAccounts[$currentMember->id] ?? []))
                        @forelse ($currentManagedAccounts as $workspaceAccount)
                            <span class="portal-member-teams__permission-tag">
                                {{ $workspaceAccount->display_name ?: (($workspaceAccount->username ? '@'.$workspaceAccount->username.' ' : '').str($workspaceAccount->provider_key)->headline()) }}
                            </span>
                        @empty
                            <p class="text-sm" style="color: var(--theme-muted-text-color);">{{ __('No channel accounts assigned yet.') }}</p>
                        @endforelse
                    </div>
                </div>
            @endif
        </div>
    </section>
</div>