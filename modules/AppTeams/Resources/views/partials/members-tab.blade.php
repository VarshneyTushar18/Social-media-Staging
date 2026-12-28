<div
    class="rounded-[1.25rem] border"
    style="border-color: rgba(var(--theme-border-color-rgb), 0.68); background-color: color-mix(in srgb, var(--theme-surface-overlay) 98%, transparent);"
>
    <div class="border-b px-5 py-4" style="border-color: rgba(var(--theme-border-color-rgb), 0.68);">
        <p class="text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ __('Members') }}</p>
        <p class="mt-1 text-sm" style="color: var(--theme-muted-text-color);">{{ __('Set workspace roles and per-agent access for each member.') }}</p>
    </div>
    <div class="divide-y" style="divide-color: rgba(var(--theme-border-color-rgb), 0.68);">
        @foreach ($team->members as $member)
            @php
                $isOwner = (int) $team->owner_user_id === (int) $member->id;
                $roleLabel = $isOwner ? __('Owner') : __(str(($member->pivot->role ?? 'member'))->headline()->toString());
                $accessTags = \Modules\AppTeams\Support\TeamMemberAccessPresenter::tags(
                    $team,
                    $member,
                    (array) ($memberPermissions[$member->id] ?? []),
                    $isOwner,
                );
            @endphp
            <div class="flex flex-col gap-4 px-5 py-5 lg:flex-row lg:items-start lg:justify-between">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="truncate text-base font-semibold" style="color: var(--theme-header-text-color);">{{ $member->name }}</p>
                        <span class="rounded-md px-2 py-0.5 text-[10px] font-bold uppercase tracking-[0.14em]" style="background-color: rgba(var(--theme-accent-rgb), 0.12); color: var(--theme-header-text-color);">
                            {{ strtoupper($roleLabel) }}
                        </span>
                    </div>
                    <p class="mt-1 text-sm" style="color: var(--theme-muted-text-color);">{{ '@'.$member->username }} | {{ $member->email }}</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach ($accessTags as $tag)
                            <span class="rounded-md px-2.5 py-1 text-[10px] font-semibold uppercase tracking-[0.12em]" style="background-color: rgba(var(--theme-accent-rgb), 0.08); color: var(--theme-header-text-color);">
                                {{ $tag }}
                            </span>
                        @endforeach
                    </div>
                </div>

                @if ($canManageMembers)
                    <div class="flex shrink-0 flex-wrap items-center gap-2 lg:pt-1">
                        @include('appteams::partials.members-permissions-modal', [
                            'member' => $member,
                            'isOwner' => $isOwner,
                        ])

                        @if (! $isOwner)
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
                @endif
            </div>
        @endforeach
    </div>
</div>