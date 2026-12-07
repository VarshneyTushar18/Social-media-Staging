@php
    $deleteTeamModel = $directoryDeleteTeam ?? null;
@endphp

<x-ui.modal
    width="sm"
    open-event="team-directory-delete-open"
    close-event="team-directory-delete-close"
    :title="__('Delete team?')"
    :description="$deleteTeamModel
        ? __('Deleting :team will permanently remove members, pending invites, conversations, and other team data. This action cannot be undone.', ['team' => $deleteTeamModel->name])
        : __('Members, invites, and team data will be removed permanently.')"
>
    @if ($deleteTeamModel)
        <div class="rounded-[1rem] border px-4 py-3 text-sm leading-6" style="border-color: rgba(var(--theme-border-color-rgb), 0.55); background: color-mix(in srgb, var(--theme-surface-base) 90%, transparent); color: var(--theme-muted-text-color);">
            <p class="font-semibold" style="color: var(--theme-header-text-color);">{{ $deleteTeamModel->name }}</p>
            @if (filled($deleteTeamModel->description))
                <p class="mt-1">{{ $deleteTeamModel->description }}</p>
            @endif
        </div>
    @endif

    <x-slot:footer>
        <div class="flex w-full flex-wrap items-center justify-end gap-2">
            <x-ui.button
                type="button"
                variant="outline"
                wire:click="cancelDirectoryDelete"
                x-on:click="$dispatch('team-directory-delete-close')"
            >
                {{ __('Cancel') }}
            </x-ui.button>
            <x-ui.button
                type="button"
                variant="danger"
                wire:click="confirmDirectoryDeleteTeam"
                wire:loading.attr="disabled"
                wire:target="confirmDirectoryDeleteTeam"
            >
                {{ __('Delete team') }}
            </x-ui.button>
        </div>
    </x-slot:footer>
</x-ui.modal>