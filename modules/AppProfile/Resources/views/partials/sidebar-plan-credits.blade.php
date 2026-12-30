@auth
    <div data-portal-tour="plan-credits">
    @php
        $user = auth()->user();
        $billingUser = $user?->creditBillingUser();
        $hasBillingAccess = $billingUser?->hasActivePlan();
        $plan = $billingUser?->plan;
        $creditSummary = $user?->creditSummary() ?? ['limit' => null, 'used' => 0, 'remaining' => null, 'unlimited' => true];
        $creditMeter = \Modules\AppCredits\Support\CreditQuotaMeter::fromSummary($creditSummary);
        $upgradeLabel = $hasBillingAccess ? __('Upgrade plan') : __('Choose plan');
        $canManageBilling = \Modules\AppCredits\Support\PortalCreditAccess::userCanManagePortalBilling($user);
        $packagesUrl = $canManageBilling && Route::has('portal.packages') ? route('portal.packages') : null;
        $creditsUrl = $canManageBilling && Route::has('portal.credits') ? route('portal.credits') : null;
        $creditsCompactLabel = $creditSummary['unlimited']
            ? __('Unlimited')
            : ($creditMeter['remaining'] !== null || ($creditSummary['remaining'] ?? null) !== null
                ? __(':credits left', ['credits' => number_format($creditMeter['remaining'])])
                : __('Credits'));
        $collapsedTitle = trim(($plan?->name ?? __('Plan')).' · '.$creditsCompactLabel);
    @endphp

    <div
        x-cloak
        x-show="!sidebarContentVisible"
    >
        @if ($packagesUrl)
            <a
                href="{{ $packagesUrl }}"
                wire:navigate
                class="inline-flex h-10 w-10 items-center justify-center rounded-[0.85rem] border transition hover:opacity-90"
                style="border-color: color-mix(in srgb, var(--theme-border-color) 72%, transparent 28%); background: color-mix(in srgb, var(--theme-accent,#2563eb) 10%, var(--theme-surface-base) 90%); color: var(--theme-accent,#2563eb);"
                title="{{ $collapsedTitle }}"
                aria-label="{{ $collapsedTitle }}"
            >
                <i class="fa-solid fa-bolt text-sm"></i>
            </a>
        @endif
    </div>

    <div
        x-cloak
        x-show="sidebarContentVisible"
        x-transition:enter="transition ease-out duration-140"
        x-transition:enter-start="opacity-0 -translate-x-1"
        x-transition:enter-end="opacity-100 translate-x-0"
        class="rounded-[1rem] border px-3.5 py-3.5"
        style="border-color: rgba(var(--theme-border-color-rgb), 0.45); background: linear-gradient(180deg, color-mix(in srgb, var(--theme-accent) 7%, var(--theme-surface-base) 93%) 0%, var(--theme-surface-base) 100%);"
    >
        <div class="min-w-0">
            <p class="truncate text-base font-semibold tracking-[-0.02em]" style="color: var(--theme-sidebar-text-color, var(--theme-header-text-color));">
                {{ $plan?->name ?? __('No plan assigned') }}
            </p>
            <p class="mt-1 text-xs font-medium" style="color: var(--theme-muted-text-color);">
                @if ($creditSummary['unlimited'])
                    <span class="text-emerald-500">{{ __('Unlimited') }}</span>
                @elseif ($creditMeter['total'] > 0 || $creditMeter['remaining'] > 0)
                    {{ __(':credits credits left', ['credits' => number_format($creditMeter['remaining'])]) }}
                @else
                    {{ __('Credits unavailable') }}
                @endif
            </p>
        </div>

        @if ($creditSummary['unlimited'])
            <p class="mt-3 text-[11px] leading-5" style="color: var(--theme-muted-text-color);">
                {{ __(':used credits consumed this billing period (unlimited plan).', ['used' => number_format(max(0, (int) ($creditSummary['used'] ?? 0)))]) }}
            </p>
        @else
            @include('appcredits::partials.credit-quota-meter', [
                'meter' => $creditMeter,
                'class' => 'mt-3',
            ])
        @endif

        <div class="mt-3.5 space-y-2">
            @if ($packagesUrl)
                <x-ui.button href="{{ $packagesUrl }}" size="sm" block class="w-full justify-center !text-xs" wire:navigate>
                    {{ $upgradeLabel }}
                    <i class="fa-solid {{ $hasBillingAccess ? 'fa-arrow-trend-up' : 'fa-arrow-right' }} text-[10px] opacity-90" aria-hidden="true"></i>
                </x-ui.button>
            @endif
            @if ($creditsUrl)
                <x-ui.button href="{{ $creditsUrl }}" variant="outline" size="sm" block class="w-full justify-center !text-xs" wire:navigate>
                    {{ __('Buy credits') }}
                    <i class="fa-solid fa-plus text-[10px] opacity-90" aria-hidden="true"></i>
                </x-ui.button>
            @endif
        </div>
    </div>
    </div>
@endauth