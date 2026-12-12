@if ($drawerAgency)
    @php
        $owner = $drawerAgency->owner;
        $row = $drawerRow ?? [];
        $impact = $drawerImpact !== [] ? $drawerImpact : [];
        $billingUrl = route('admin-payment-subscriptions.index');
    @endphp
    <div
        class="fixed inset-0 z-[130] flex justify-end"
        role="dialog"
        aria-modal="true"
        style="top: var(--app-shell-header-height, 79px); height: calc(100dvh - var(--app-shell-header-height, 79px));"
    >
        <button type="button" class="absolute inset-0 bg-slate-900/50" wire:click="closeDrawer" aria-label="{{ __('Close drawer') }}"></button>

        <aside
            class="relative flex h-full w-full max-w-lg flex-col overflow-y-auto border-l shadow-xl"
            style="background: var(--theme-surface-base); border-color: var(--theme-border-color);"
        >
            <header class="flex items-center gap-3 border-b p-5" style="border-color: var(--theme-border-color);">
                <button
                    type="button"
                    class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border transition hover:opacity-90"
                    style="border-color: var(--theme-border-color); background: color-mix(in srgb, var(--theme-surface-overlay) 92%, transparent); color: var(--theme-header-text-color);"
                    wire:click="closeDrawer"
                    aria-label="{{ __('Close') }}"
                >
                    <i class="fa-solid fa-xmark text-base leading-none" aria-hidden="true"></i>
                </button>
                <div class="flex min-w-0 flex-1 items-center gap-3">
                    <span class="agency-avatar">{{ $drawerAgency->ownerInitials() }}</span>
                    <div class="min-w-0">
                        <h2 class="truncate text-lg font-semibold" style="color: var(--theme-header-text-color);">{{ $drawerAgency->displayName() }}</h2>
                        <p class="truncate text-sm" style="color: var(--theme-muted-text-color);">{{ $owner?->email }}</p>
                    </div>
                </div>
            </header>

            <div class="flex-1 space-y-6 p-5 text-sm">
                <section>
                    <h3 class="text-xs font-semibold uppercase tracking-wide" style="color: var(--theme-muted-text-color);">{{ __('Overview') }}</h3>
                    <dl class="mt-3 space-y-2">
                        <div class="flex justify-between gap-4"><dt>{{ __('Status') }}</dt><dd><x-ui.badge :variant="$drawerAgency->statusBadgeVariant()">{{ $drawerAgency->statusLabel() }}</x-ui.badge></dd></div>
                        <div class="flex justify-between gap-4"><dt>{{ __('Plan') }}</dt><dd>{{ $drawerAgency->planLabel() }}</dd></div>
                        <div class="flex justify-between gap-4"><dt>{{ __('Onboarded') }}</dt><dd>{{ $drawerAgency->onboardedAt()?->format('Y-m-d') ?? '—' }}</dd></div>
                        <div class="flex justify-between gap-4"><dt>{{ __('Last active') }}</dt><dd>{{ optional($row['last_active'] ?? null)->format('Y-m-d') ?? '—' }}</dd></div>
                    </dl>
                </section>

                <section>
                    <h3 class="text-xs font-semibold uppercase tracking-wide" style="color: var(--theme-muted-text-color);">{{ __('Usage') }}</h3>
                    <dl class="mt-3 space-y-2">
                        <div class="flex justify-between"><dt>{{ __('Credits left') }}</dt><dd>{{ ($row['credits_remaining'] ?? null) === null ? __('Unlimited') : number_format((int) $row['credits_remaining']) }}</dd></div>
                        <div class="flex justify-between"><dt>{{ __('AI generations') }}</dt><dd>{{ number_format($impact['ai_generations'] ?? 0) }}</dd></div>
                        <div class="flex justify-between"><dt>{{ __('Posts') }}</dt><dd>{{ number_format($impact['posts'] ?? 0) }}</dd></div>
                        <div class="flex justify-between"><dt>{{ __('Social accounts') }}</dt><dd>{{ number_format($impact['social_accounts'] ?? 0) }}</dd></div>
                    </dl>
                </section>

                <section>
                    <h3 class="text-xs font-semibold uppercase tracking-wide" style="color: var(--theme-muted-text-color);">{{ __('Teams and members') }}</h3>
                    <ul class="mt-3 space-y-2">
                        @forelse ($teamsForDrawer as $team)
                            <li x-data="{ expanded: false }" class="rounded-lg border p-3" style="border-color: var(--theme-border-color);">
                                <button type="button" class="flex w-full items-center justify-between text-left font-medium" style="color: var(--theme-header-text-color);" x-on:click="expanded = !expanded">
                                    <span>{{ $team->name }}</span>
                                    <span class="text-xs" style="color: var(--theme-muted-text-color);">{{ $team->members->count() }} {{ __('members') }}</span>
                                </button>
                                <ul x-show="expanded" x-cloak class="mt-2 space-y-1 border-t pt-2 text-xs" style="border-color: var(--theme-border-color); color: var(--theme-muted-text-color);">
                                    @foreach ($team->members as $member)
                                        <li>{{ $member->name }} — {{ $member->pivot->role ?? __('Member') }}</li>
                                    @endforeach
                                </ul>
                            </li>
                        @empty
                            <li style="color: var(--theme-muted-text-color);">{{ __('No teams yet.') }}</li>
                        @endforelse
                    </ul>
                </section>

                <section>
                    <h3 class="text-xs font-semibold uppercase tracking-wide" style="color: var(--theme-muted-text-color);">{{ __('Billing') }}</h3>
                    <p class="mt-2 text-sm" style="color: var(--theme-muted-text-color);">{{ __('Plan and credits are read-only here and come from subscriptions.') }}</p>
                    <x-ui.button href="{{ $billingUrl }}" variant="outline" class="mt-3" wire:navigate>{{ __('View in billing') }}</x-ui.button>
                </section>
            </div>

            <footer class="flex flex-wrap items-center gap-2 border-t p-4" style="border-color: var(--theme-border-color);">
                @if ($owner && $authUser?->canImpersonate() && $owner->canBeImpersonatedBy($authUser) && ! $owner->isSuperAdmin())
                    <x-ui.button
                        type="button"
                        x-on:click="$wire.closeDrawer(); $nextTick(() => document.getElementById('agency-impersonate-{{ $drawerAgency->id }}')?.click())"
                    >{{ __('Open portal as owner') }}</x-ui.button>
                @endif
                @if ($authUser?->isSuperAdmin())
                    @if ((string) $drawerAgency->status === 'suspended')
                        <x-ui.button type="button" variant="outline" wire:click="reactivateAgency({{ $drawerAgency->id }})">{{ __('Reactivate') }}</x-ui.button>
                    @else
                        <x-ui.button
                            type="button"
                            variant="outline"
                            x-on:click="$wire.closeDrawer(); $nextTick(() => document.getElementById('agency-suspend-{{ $drawerAgency->id }}')?.click())"
                        >{{ __('Suspend') }}</x-ui.button>
                    @endif
                    <x-ui.button
                        type="button"
                        variant="danger"
                        class="ml-auto"
                        x-on:click="$wire.closeDrawer(); $wire.prepareDeleteDialog({{ $drawerAgency->id }}); $nextTick(() => document.getElementById('agency-delete-{{ $drawerAgency->id }}')?.click())"
                    >{{ __('Delete') }}</x-ui.button>
                @endif
            </footer>
        </aside>
    </div>
@endif