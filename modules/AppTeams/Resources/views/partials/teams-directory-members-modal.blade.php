@php
    $directoryMembersTeamModel = $directoryMembersTeam ?? null;
    $directoryMemberCount = $directoryMembersTeamModel?->members?->count() ?? 0;
@endphp

<x-ui.modal
    width="lg"
    open-event="team-directory-members-open"
    close-event="team-directory-members-close"
    :title="$directoryMembersTeamModel ? $directoryMembersTeamModel->name.' — '.__('Members') : __('Members')"
    :description="$directoryMembersTeamModel
        ? trans_choice(':count person in this team|:count people in this team', $directoryMemberCount, ['count' => number_format($directoryMemberCount)])
        : null"
    body-class="max-h-[min(28rem,55vh)]"
>
    @if ($directoryMembersTeamModel)
        <div class="divide-y border-t-0" style="border-color: rgba(var(--theme-border-color-rgb), 0.55);">
            @foreach ($directoryMembersTeamModel->members as $member)
                @php
                    $isOwner = (int) $directoryMembersTeamModel->owner_user_id === (int) $member->id;
                    $roleLabel = $isOwner
                        ? __('Owner')
                        : __(str((string) ($member->pivot->role ?? 'member'))->headline()->toString());
                @endphp
                <div class="flex items-center gap-4 py-4 first:pt-0 last:pb-0" wire:key="directory-member-{{ $directoryMembersTeamModel->id }}-{{ $member->id }}">
                    <x-ui.avatar :name="$member->name" :seed="$member->email" size="md" />
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ $member->name }}</p>
                        <p class="mt-1 truncate text-sm" style="color: var(--theme-muted-text-color);">{{ $member->email }}</p>
                    </div>
                    <div class="flex shrink-0 flex-wrap items-center justify-end gap-2">
                        <x-ui.badge :variant="$isOwner ? 'primary' : 'neutral'">{{ $roleLabel }}</x-ui.badge>
                        @if (($directoryCanManageMembers ?? false) && ! $isOwner)
                            <x-ui.button
                                type="button"
                                size="sm"
                                variant="outline"
                                wire:click="removeDirectoryMember({{ $member->id }})"
                                wire:confirm="{{ __('Remove this member from the team?') }}"
                            >
                                {{ __('Remove') }}
                            </x-ui.button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <p class="text-sm" style="color: var(--theme-muted-text-color);">{{ __('Select a team to view its members.') }}</p>
    @endif

    <x-slot:footer>
        <div class="flex w-full flex-wrap items-center justify-end gap-2">
            <x-ui.button type="button" variant="outline" x-on:click="$dispatch('team-directory-members-close')">
                {{ __('Close') }}
            </x-ui.button>
            @if ($directoryMembersTeamModel && ($directoryCanManageInvites ?? false))
                <x-ui.button type="button" wire:click="openDirectoryInvite">
                    <i class="fa-solid fa-user-plus"></i>
                    {{ __('Invite member') }}
                </x-ui.button>
            @endif
        </div>
    </x-slot:footer>
</x-ui.modal>