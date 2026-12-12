@if ($editTeam)
    <div
        class="fixed inset-0 z-[130] flex items-center justify-center p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="team-edit-title"
        wire:keydown.escape.window="closeTeamEdit"
    >
        <button type="button" class="absolute inset-0 bg-slate-900/60" wire:click="closeTeamEdit" data-no-loading aria-label="{{ __('Close') }}"></button>

        <div
            class="relative w-full max-w-md overflow-hidden rounded-2xl border shadow-2xl"
            style="background: var(--theme-surface-base); border-color: var(--theme-border-color);"
        >
            <header class="flex items-center gap-3 border-b px-5 py-4" style="border-color: var(--theme-border-color);">
                <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-white" style="background: #2f6fdd;">
                    <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                </span>
                <h2 id="team-edit-title" class="min-w-0 flex-1 text-lg font-semibold" style="color: var(--theme-header-text-color);">{{ __('Edit team') }}</h2>
            </header>

            <form wire:submit="saveTeamEdit" class="space-y-5 p-5">
                <x-ui.input wire:model.defer="editForm.name" name="edit_name" :label="__('Team name')" :error="$errors->first('editForm.name')" required autofocus />

                <x-ui.textarea
                    wire:model.defer="editForm.description"
                    name="edit_description"
                    :label="__('Description')"
                    :error="$errors->first('editForm.description')"
                    rows="4"
                    :placeholder="__('Optional description for this team.')"
                />

                <footer class="flex flex-wrap items-center justify-end gap-2 border-t pt-4" style="border-color: var(--theme-border-color);">
                    <x-ui.button type="button" variant="outline" wire:click="closeTeamEdit" data-no-loading>{{ __('Cancel') }}</x-ui.button>
                    <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="saveTeamEdit">
                        <span wire:loading.remove wire:target="saveTeamEdit">{{ __('Save changes') }}</span>
                        <span wire:loading wire:target="saveTeamEdit">{{ __('Saving…') }}</span>
                    </x-ui.button>
                </footer>
            </form>
        </div>
    </div>
@endif