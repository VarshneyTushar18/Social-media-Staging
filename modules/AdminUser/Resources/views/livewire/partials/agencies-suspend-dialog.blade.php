<x-ui.dialog :title="__('Suspend agency')" width="sm" dismissible>
    <x-slot:trigger>
        <button id="agency-suspend-{{ $agency->id }}" type="button" class="hidden"></button>
    </x-slot:trigger>

    <div class="space-y-4">
        <x-ui.select wire:model="suspendReason" :label="__('Reason')">
            @foreach ($suspendReasons as $value => $label)
                <option value="{{ $value }}">{{ $label }}</option>
            @endforeach
        </x-ui.select>

        <x-ui.textarea wire:model="suspendNote" rows="3" :label="__('Note to owner (optional)')" />
    </div>

    <x-slot:footer>
        <div class="flex justify-end gap-3">
            <x-ui.button type="button" variant="outline" x-on:click="open = false">{{ __('Cancel') }}</x-ui.button>
            <x-ui.button type="button" variant="danger" wire:click="suspendAgency({{ $agency->id }})" x-on:click="open = false">{{ __('Suspend') }}</x-ui.button>
        </div>
    </x-slot:footer>
</x-ui.dialog>