<div class="mx-auto max-w-[42rem] space-y-5">
    <x-ui.page-hero
        :eyebrow="__('Super Admin')"
        :title="__('Edit team')"
        :description="__('Update the team name and description.')"
        icon="fa-solid fa-people-group"
    >
        <x-slot:actions>
            <x-ui.button href="{{ route('admin-user-teams.index') }}" variant="outline" wire:navigate>{{ __('Back to teams') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-hero>

    <x-ui.card padding="none">
        <div class="border-b px-5 py-4" style="border-color: var(--theme-border-color);">
            <h2 class="text-lg font-semibold tracking-[-0.02em]" style="color: var(--theme-header-text-color);">
                {{ __('Team details') }}
            </h2>
        </div>

        <form wire:submit="save" class="space-y-6 p-5">
            <x-ui.input wire:model.defer="form.name" name="name" :label="__('Team name')" :error="$errors->first('form.name')" required autofocus />

            <x-ui.textarea
                wire:model.defer="form.description"
                name="description"
                :label="__('Description')"
                :error="$errors->first('form.description')"
                rows="5"
                :placeholder="__('Optional description for this team.')"
            />

            <div class="flex flex-wrap items-center justify-end gap-3 border-t pt-5" style="border-color: var(--theme-border-color);">
                <x-ui.button href="{{ route('admin-user-teams.index') }}" variant="outline" wire:navigate>{{ __('Cancel') }}</x-ui.button>
                <x-ui.button type="submit">{{ __('Save changes') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</div>