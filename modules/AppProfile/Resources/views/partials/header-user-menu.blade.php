@auth
    @php($user = auth()->user())
    @php($isPortal = request()->routeIs('portal.*'))
    @php($hasBillingAccess = $user?->hasActivePlan() && \Modules\AppCredits\Support\PortalCreditAccess::userCanManagePortalBilling($user))

    <x-ui.dropdown-menu align="right" width="auto" class="min-w-[16rem]">
        <x-slot:trigger>
            <button
                type="button"
                class="inline-flex h-11 w-11 items-center justify-center rounded-[0.85rem] border border-slate-200/80 shadow-[0_12px_24px_-20px_rgba(15,23,42,0.22)] transition hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800/80"
                style="background-color: rgba(var(--theme-header-surface-rgb), 0.9); border-color: var(--theme-shell-border-color);"
                aria-label="{{ __('User menu') }}"
            >
                <x-ui.avatar :src="$user?->avatar_url" :name="$user?->name" size="sm" />
            </button>
        </x-slot:trigger>

        <div class="px-3 py-2">
            <p class="max-w-[13rem] truncate text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ $user?->name }}</p>
            <p class="mt-0.5 max-w-[13rem] truncate text-xs" style="color: var(--theme-muted-text-color);">{{ $user?->email }}</p>
        </div>

        <div class="my-1 h-px" style="background-color: color-mix(in srgb, var(--theme-border-color) 65%, transparent);"></div>

        @if ($isPortal)
            <x-ui.dropdown-menu-item :href="route('portal.profile')" icon="fa-solid fa-user-pen" wire:navigate>
                {{ __('Profile') }}
            </x-ui.dropdown-menu-item>

            @if ($hasBillingAccess)
                <x-ui.dropdown-menu-item :href="route('portal.packages')" icon="fa-solid fa-box-open" wire:navigate>
                    {{ __('Packages') }}
                </x-ui.dropdown-menu-item>

                <x-ui.dropdown-menu-item :href="route('portal.credits')" icon="fa-solid fa-bolt" wire:navigate>
                    {{ __('Credits') }}
                </x-ui.dropdown-menu-item>

                <x-ui.dropdown-menu-item :href="route('portal.billing')" icon="fa-solid fa-credit-card" wire:navigate>
                    {{ __('Billing') }}
                </x-ui.dropdown-menu-item>

                <x-ui.dropdown-menu-item :href="route('portal.invoices')" icon="fa-solid fa-receipt" wire:navigate>
                    {{ __('Invoices') }}
                </x-ui.dropdown-menu-item>
            @endif

            <x-ui.dropdown-menu-item :href="route('portal.activity')" icon="fa-solid fa-clipboard-list" wire:navigate>
                {{ __('Activity Log') }}
            </x-ui.dropdown-menu-item>
        @else
            <x-ui.dropdown-menu-item :href="route('admin-users.edit', $user)" icon="fa-solid fa-user-pen" wire:navigate>
                {{ __('Profile') }}
            </x-ui.dropdown-menu-item>

            <x-ui.dropdown-menu-item :href="route('admin-user-logs.index')" icon="fa-solid fa-clipboard-list" wire:navigate>
                {{ __('User Logs') }}
            </x-ui.dropdown-menu-item>

            <x-ui.dropdown-menu-item :href="route('settings.general')" icon="fa-solid fa-gear" wire:navigate>
                {{ __('Settings') }}
            </x-ui.dropdown-menu-item>
        @endif

        <div class="my-1 h-px" style="background-color: color-mix(in srgb, var(--theme-border-color) 65%, transparent);"></div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-ui.dropdown-menu-item type="submit" icon="fa-solid fa-arrow-right-from-bracket" class="w-full">
                {{ __('Logout') }}
            </x-ui.dropdown-menu-item>
        </form>
    </x-ui.dropdown-menu>
@endauth
