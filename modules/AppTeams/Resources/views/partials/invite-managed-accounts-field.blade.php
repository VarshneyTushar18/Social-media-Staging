<x-ui.field :label="__('Managed accounts')" :help="__('Choose which channel accounts this invited member will be allowed to view and manage after joining.')">
    <div class="grid gap-3 md:grid-cols-2">
        @foreach ($workspaceAccounts as $workspaceAccount)
            <x-ui.checkbox
                wire:model.live="inviteManagedAccounts"
                data-no-loading
                :value="$workspaceAccount->id"
                :label="$workspaceAccount->display_name ?: (($workspaceAccount->username ? '@'.$workspaceAccount->username.' ' : '').str($workspaceAccount->provider_key)->headline())"
            />
        @endforeach
    </div>
    @if ($errors->first('inviteManagedAccounts') || $errors->first('inviteManagedAccounts.*'))
        <p class="mt-2 text-sm font-medium" style="color: var(--theme-danger-color);">{{ $errors->first('inviteManagedAccounts') ?: $errors->first('inviteManagedAccounts.*') }}</p>
    @endif
</x-ui.field>