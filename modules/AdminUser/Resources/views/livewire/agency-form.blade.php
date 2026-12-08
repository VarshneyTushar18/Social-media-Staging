<div class="mx-auto max-w-[84rem] space-y-5">
    <x-ui.page-hero
        :eyebrow="__('Agency administration')"
        :title="__('Manage agency')"
        :description="__('The agency owner is the account that onboarded. Agencies are created through signup and onboarding, not from the admin panel.')"
        icon="fa-solid fa-building-user"
    >
        <x-slot:actions>
            <x-ui.button href="{{ route('admin-agencies.index') }}" variant="outline" wire:navigate>{{ __('Back to agencies') }}</x-ui.button>
            @if ($agency->owner)
                <x-ui.button href="{{ route('admin-users.edit', $agency->owner) }}" variant="outline" wire:navigate>{{ __('Manage owner login') }}</x-ui.button>
            @endif
        </x-slot:actions>
    </x-ui.page-hero>

    <section class="grid gap-5 xl:grid-cols-[1.12fr_0.88fr]">
        <x-ui.card padding="none">
            <div class="border-b px-5 py-4" style="border-color: var(--theme-border-color);">
                <p class="text-[11px] font-semibold uppercase tracking-[0.22em]" style="color: var(--theme-muted-text-color);">{{ __('Agency form') }}</p>
                <h2 class="mt-2 text-[1.45rem] font-semibold tracking-[-0.03em]" style="color: var(--theme-header-text-color);">
                    {{ __('Agency details') }}
                </h2>
            </div>

            <form wire:submit="save" class="space-y-6 p-5">
                <x-ui.input wire:model.defer="agency_name" name="agency_name" :label="__('Agency / workspace name')" :error="$errors->first('agency_name')" required autofocus />

                @if ($agency->owner)
                    <article class="rounded-[0.9rem] border p-4" style="border-color: var(--theme-border-color); background: var(--theme-surface-soft);">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.2em]" style="color: var(--theme-muted-text-color);">{{ __('Agency owner') }}</p>
                        <p class="mt-1 text-sm leading-6" style="color: var(--theme-muted-text-color);">{{ __('This user completed onboarding and owns the agency.') }}</p>
                        <div class="mt-4 space-y-2 text-sm">
                            <p class="font-semibold" style="color: var(--theme-header-text-color);">{{ $agency->owner->name }}</p>
                            <p style="color: var(--theme-muted-text-color);">{{ $agency->owner->email }}</p>
                            <p style="color: var(--theme-muted-text-color);">{{ '@'.$agency->owner->username }}</p>
                            <p class="text-xs" style="color: var(--theme-muted-text-color);">{{ __('Onboarded') }}: {{ $agency->onboardedAt()?->format('Y-m-d') ?? '—' }}</p>
                        </div>
                    </article>
                @endif

                <div class="flex flex-wrap items-center justify-end gap-3 border-t pt-5" style="border-color: var(--theme-border-color);">
                    <x-ui.button href="{{ route('admin-agencies.index') }}" variant="outline" wire:navigate>{{ __('Cancel') }}</x-ui.button>
                    <x-ui.button type="submit">{{ __('Save changes') }}</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        <x-ui.card>
            <p class="text-[11px] font-semibold uppercase tracking-[0.22em]" style="color: var(--theme-muted-text-color);">{{ __('Snapshot') }}</p>
            <div class="mt-4 grid gap-3">
                <div class="flex items-center justify-between rounded-[0.9rem] border px-4 py-3 text-sm" style="border-color: var(--theme-border-color);">
                    <span style="color: var(--theme-muted-text-color);">{{ __('Status') }}</span>
                    <x-ui.badge :variant="$agency->statusBadgeVariant()">{{ $agency->statusLabel() }}</x-ui.badge>
                </div>
                <div class="flex items-center justify-between rounded-[0.9rem] border px-4 py-3 text-sm" style="border-color: var(--theme-border-color);">
                    <span style="color: var(--theme-muted-text-color);">{{ __('Teams') }}</span>
                    <span class="font-semibold" style="color: var(--theme-header-text-color);">{{ number_format($teamCount) }}</span>
                </div>
                <div class="flex items-center justify-between rounded-[0.9rem] border px-4 py-3 text-sm" style="border-color: var(--theme-border-color);">
                    <span style="color: var(--theme-muted-text-color);">{{ __('Members') }}</span>
                    <span class="font-semibold" style="color: var(--theme-header-text-color);">{{ number_format($memberCount) }}</span>
                </div>
            </div>
        </x-ui.card>
    </section>
</div>