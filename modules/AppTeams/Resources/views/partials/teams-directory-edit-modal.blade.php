<x-ui.modal
    width="md"
    open-event="team-directory-edit-open"
    close-event="team-directory-edit-close"
    :title="__('Edit team')"
    :description="__('Update your team details.')"
    :initially-open="$errors->hasAny(['directory_team_name', 'directory_team_description'])"
>
    <form id="team-directory-edit-form" wire:submit="saveDirectoryTeam" class="space-y-4">
        <x-ui.input
            wire:model.defer="directory_team_name"
            name="directory_team_name"
            :label="__('Team name')"
            :error="$errors->first('directory_team_name')"
        />
        <x-ui.textarea
            wire:model.defer="directory_team_description"
            name="directory_team_description"
            :label="__('Description')"
            rows="4"
            :error="$errors->first('directory_team_description')"
        >{{ $directory_team_description }}</x-ui.textarea>
    </form>

    <x-slot:footer>
        <div class="flex justify-end gap-2">
            <x-ui.button type="button" variant="outline" x-on:click="$dispatch('team-directory-edit-close')">{{ __('Cancel') }}</x-ui.button>
            <x-ui.button type="submit" form="team-directory-edit-form" wire:loading.attr="disabled" wire:target="saveDirectoryTeam">{{ __('Save changes') }}</x-ui.button>
        </div>
    </x-slot:footer>
</x-ui.modal>