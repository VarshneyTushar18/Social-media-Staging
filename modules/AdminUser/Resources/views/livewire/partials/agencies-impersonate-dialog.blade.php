<x-ui.dialog :title="__('Open portal as :name?', ['name' => $owner->name])" width="sm" dismissible>
    <x-slot:trigger>
        <button id="agency-impersonate-{{ $agency->id }}" type="button" class="hidden"></button>
    </x-slot:trigger>

    <div class="flex items-center gap-3 rounded-xl border p-4" style="border-color: var(--theme-border-color);">
        <span class="agency-avatar">{{ $agency->ownerInitials() }}</span>
        <span class="min-w-0">
            <p class="font-semibold" style="color: var(--theme-header-text-color);">{{ $owner->name }}</p>
            <p class="text-sm" style="color: var(--theme-muted-text-color);">{{ $owner->email }}</p>
            <p class="text-xs" style="color: var(--theme-muted-text-color);">{{ $agency->planLabel() }}</p>
        </span>
    </div>

    <p class="mt-4 text-sm leading-6" style="color: var(--theme-muted-text-color);">
        {{ __('You will browse this workspace as the owner until you click Return to admin. The session is recorded in the audit log.') }}
    </p>

    <label class="mt-4 flex items-start gap-2 text-sm" style="color: var(--theme-header-text-color);">
        <input type="checkbox" wire:model="impersonateReadOnly" class="mt-1 rounded border-slate-300" checked />
        <span>{{ __('Read-only mode (block create, edit and delete)') }} <span class="text-xs" style="color: var(--theme-warning-color);">— {{ __('enforcement TODO: banner only') }}</span></span>
    </label>

    <x-slot:footer>
        <div class="flex justify-end gap-3">
            <x-ui.button type="button" variant="outline" x-on:click="open = false">{{ __('Cancel') }}</x-ui.button>
            <form method="POST" action="{{ route('admin-users.impersonate', $owner) }}">
                @csrf
                <input type="hidden" name="read_only" value="1" x-bind:value="$wire.impersonateReadOnly ? '1' : '0'" />
                <x-ui.button type="submit">{{ __('Continue') }}</x-ui.button>
            </form>
        </div>
    </x-slot:footer>
</x-ui.dialog>