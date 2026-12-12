@auth
    <div data-portal-tour="plan-credits">
    @php($user = auth()->user())
    @php($billingUser = $user?->creditBillingUser())
    @php($hasBillingAccess = $billingUser?->hasActivePlan())
    @php($plan = $billingUser?->plan)
    @php($creditSummary = $user?->creditSummary() ?? ['limit' => null, 'used' => 0, 'remaining' => null, 'unlimited' => true])
    @php($creditLimit = is_numeric($creditSummary['limit'] ?? null) ? max(0, (int) $creditSummary['limit']) : null)
    @php($creditsUsed = max(0, (int) ($creditSummary['used'] ?? 0)))
    @php($creditsRemaining = $creditSummary['remaining'] ?? null)
    @php($creditsUsedPercent = $creditLimit && $creditLimit > 0 ? min(100, (int) round(($creditsUsed / $creditLimit) * 100)) : null)
    @php($planActionLabel = $hasBillingAccess ? __('Upgrade') : __('Choose plan'))
    @php($creditsCompactLabel = $creditSummary['unlimited']
        ? __('Unlimited')
        : ($creditsRemaining !== null
            ? __(':credits left', ['credits' => number_format((int) $creditsRemaining)])
            : __('Credits')))
    @php($collapsedTitle = trim(($plan?->name ?? __('Plan')).' · '.$creditsCompactLabel))

    <div
        x-cloak
        x-show="!sidebarContentVisible"
    >
        <a
            href="{{ route('portal.packages') }}"
            wire:navigate
            class="inline-flex h-10 w-10 items-center justify-center rounded-[0.85rem] border transition hover:opacity-90"
            style="border-color: color-mix(in srgb, var(--theme-border-color) 72%, transparent 28%); background: color-mix(in srgb, var(--theme-accent,#2563eb) 10%, var(--theme-surface-base) 90%); color: var(--theme-accent,#2563eb);"
            title="{{ $collapsedTitle }}"
            aria-label="{{ $collapsedTitle }}"
        >
            <i class="fa-solid fa-bolt text-sm"></i>
        </a>
    </div>

    <div
        x-cloak
        x-show="sidebarContentVisible"
        x-transition:enter="transition ease-out duration-140"
        x-transition:enter-start="opacity-0 -translate-x-1"
        x-transition:enter-end="opacity-100 translate-x-0"
        class="rounded-[1rem] border px-3 py-3.5"
        style="border-color: color-mix(in srgb, var(--theme-border-color) 72%, transparent 28%); background: linear-gradient(180deg, color-mix(in srgb, var(--theme-accent,#2563eb) 7%, var(--theme-surface-base) 93%) 0%, var(--theme-surface-base) 100%);"
    >
        <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
                <p class="truncate text-sm font-semibold" style="color: var(--theme-sidebar-text-color, var(--theme-header-text-color));">{{ $plan?->name ?? __('No plan assigned') }}</p>
                <p class="mt-1 text-xs font-medium {{ $creditSummary['unlimited'] ? 'text-emerald-500' : '' }}" style="{{ $creditSummary['unlimited'] ? '' : 'color: var(--theme-muted-text-color);' }}">
                    {{ $creditSummary['unlimited']
                        ? __('Unlimited')
                        : ($creditsRemaining !== null
                            ? __(':credits credits left', ['credits' => number_format((int) $creditsRemaining)])
                            : __('Credits unavailable')) }}
                </p>
            </div>

            <x-ui.button href="{{ route('portal.packages') }}" variant="primary" size="sm" class="shrink-0 !px-2.5 !text-xs" wire:navigate>
                {{ $planActionLabel }}
            </x-ui.button>
        </div>

        @if (! $creditSummary['unlimited'] && $creditLimit)
            <div class="mt-3 space-y-2">
                <div class="flex items-center justify-between gap-3 text-[10px] font-semibold uppercase tracking-[0.14em]" style="color: var(--theme-muted-text-color);">
                    <span>{{ __('Credits used') }}</span>
                    <span>{{ $creditsUsedPercent }}%</span>
                </div>
                <div class="h-1.5 overflow-hidden rounded-full bg-slate-200/70 dark:bg-slate-800">
                    <div class="h-full rounded-full" style="width: {{ $creditsUsedPercent }}%; background: linear-gradient(90deg, var(--theme-accent,#2563eb) 0%, color-mix(in srgb, var(--theme-accent,#2563eb) 72%, #8b5cf6 28%) 100%);"></div>
                </div>
                <p class="text-[11px] leading-5" style="color: var(--theme-muted-text-color);">
                    {{ __('You have :credits credits left in this quota period.', ['credits' => number_format((int) $creditsRemaining)]) }}
                </p>
            </div>
        @elseif ($creditSummary['unlimited'])
            <p class="mt-3 text-[11px] leading-5" style="color: var(--theme-muted-text-color);">
                {{ __(':used credits consumed this billing period (unlimited plan).', ['used' => number_format($creditsUsed)]) }}
            </p>
        @endif
    </div>
    </div>
@endauth