@php
    use Modules\AdminUser\Support\AdminAgencyConfig;
    use Modules\AdminUser\Support\AdminAgencyStatus;

    $metricCards = [
        [
            'label' => __('Agencies'),
            'value' => number_format($metrics['customer_agencies']),
            'description' => __('All registered agency owners'),
            'tone' => '#1e4d8c',
        ],
        [
            'label' => __('Active'),
            'value' => number_format($metrics['active']),
            'description' => __(':paid paid · :free free', ['paid' => number_format($metrics['paid']), 'free' => number_format($metrics['free'])]),
            'tone' => '#2f7d4a',
        ],
        [
            'label' => __('Teams'),
            'value' => number_format($metrics['teams']),
            'description' => __('Avg :avg per agency', ['avg' => number_format($metrics['avg_teams'], 1)]),
            'tone' => '#e8913a',
        ],
        [
            'label' => __('Members'),
            'value' => number_format($metrics['members']),
            'description' => __('Across all agencies'),
            'tone' => '#5c6b82',
        ],
    ];

    $statusOptions = [
        '' => __('All statuses'),
        'active' => __('Active'),
        'trial' => __('Trial'),
        'free' => __('Free'),
        'past_due' => __('Past due'),
        'cancelled' => __('Cancelled'),
        'expired' => __('Expired'),
        'suspended' => __('Suspended'),
    ];

    $suspendReasons = [
        'payment_dispute' => __('Payment dispute'),
        'abuse_spam' => __('Abuse or spam'),
        'owner_request' => __('Owner request'),
        'other' => __('Other'),
    ];

    $exportQuery = http_build_query(array_filter([
        'search' => $search,
        'status' => $status,
        'plan' => $plan,
        'sort' => $sort,
        'direction' => $direction,
    ]));
@endphp

<div
    class="agency-directory-digierp mx-auto max-w-[88rem] space-y-6"
    style="scroll-margin-top: var(--app-shell-header-height, 5rem);"
    x-data="{ rowMenu: null }"
    x-on:agency-toast.window="window.dispatchEvent(new CustomEvent('app-toast', { detail: { message: $event.detail.message, tone: $event.detail.tone || 'success' } }))"
    x-on:keydown.escape.window="rowMenu = null; $wire.closeDrawer()"
>
    @include('adminuser::livewire.partials.agencies-index-styles')

    <x-ui.page-hero
        :eyebrow="__('Customers')"
        :title="__('Agencies')"
        :description="__('Each row is an agency owner who signed up through onboarding. Agencies are not created from admin.')"
        :count="$metrics['customer_agencies']"
        icon="fa-solid fa-building-user"
    >
        <x-slot:actions>
            <x-ui.button href="{{ route('admin-users.index') }}" variant="outline" wire:navigate>{{ __('Open users') }}</x-ui.button>
            <x-ui.button href="{{ route('admin-agencies.export') }}?{{ $exportQuery }}" variant="outline">{{ __('Export CSV') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-hero>

    <x-ui.notice-card variant="info" icon="fa-solid fa-circle-info" :title="__('Agency directory')" :description="__('New workspaces are created when users complete agency onboarding. Platform accounts are labeled Internal in the list.')" />

    <x-ui.metric-strip :items="$metricCards" :show-icons="false" :show-progress="false" columns="md:grid-cols-2 xl:grid-cols-4" />

    <div class="agency-directory-panel rounded-xl" style="background: var(--theme-surface-base); border-color: var(--theme-border-color);">
        <div class="flex flex-col gap-4 border-b p-4 lg:flex-row lg:flex-wrap lg:items-end" style="border-color: var(--theme-border-color);">
            <div class="min-w-[12rem] flex-1">
                <x-ui.input wire:model.live.debounce.300ms="search" type="search" :label="__('Search')" :placeholder="__('Agency, owner, or email')" />
            </div>
            <div class="w-full sm:w-48">
                <label class="mb-1 block text-xs font-semibold uppercase tracking-wide" style="color: var(--theme-muted-text-color);">{{ __('Status') }}</label>
                <select wire:model.live="status" class="w-full rounded-lg border px-3 py-2 text-sm" style="border-color: var(--theme-border-color); background: var(--theme-surface-base); color: var(--theme-header-text-color);">
                    @foreach ($statusOptions as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-full sm:w-48">
                <label class="mb-1 block text-xs font-semibold uppercase tracking-wide" style="color: var(--theme-muted-text-color);">{{ __('Plan') }}</label>
                <select wire:model.live="plan" class="w-full rounded-lg border px-3 py-2 text-sm" style="border-color: var(--theme-border-color); background: var(--theme-surface-base); color: var(--theme-header-text-color);">
                    <option value="">{{ __('All plans') }}</option>
                    @foreach ($planOptions as $planOption)
                        <option value="{{ $planOption->id }}">{{ $planOption->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="overflow-x-auto" wire:loading.class="opacity-60">
            <div wire:loading.flex class="absolute inset-0 z-10 hidden items-center justify-center bg-white/40 dark:bg-slate-900/40">
                <p class="text-sm font-medium" style="color: var(--theme-muted-text-color);">{{ __('Loading agencies…') }}</p>
            </div>

            <table class="min-w-[64rem] w-full text-left text-sm">
                <thead class="text-xs font-semibold uppercase tracking-wide" style="color: var(--theme-muted-text-color); background: color-mix(in srgb, var(--theme-border-color) 25%, transparent);">
                    <tr>
                        <th class="px-4 py-3">{{ __('Agency') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3">{{ __('Plan') }}</th>
                        <th class="px-4 py-3">{{ __('Teams') }}</th>
                        <th class="px-4 py-3">{{ __('Members') }}</th>
                        <th class="px-4 py-3">{{ __('Credits left') }}</th>
                        <th class="px-4 py-3">{{ __('Last active') }}</th>
                        <th class="px-4 py-3">{{ __('Onboarded') }}</th>
                        <th class="px-4 py-3 text-right">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        @php
                            $agency = $row['agency'];
                            $owner = $agency->owner;
                            $canImpersonate = $owner && $authUser?->canImpersonate() && $owner->canBeImpersonatedBy($authUser) && ! $owner->isSuperAdmin();
                            $paidBlock = AdminAgencyStatus::hasActivePaidSubscription($owner);
                            $isInternal = $row['is_internal'] ?? false;
                        @endphp
                        <tr
                            wire:key="agency-row-{{ $agency->id }}"
                            class="cursor-pointer border-t transition hover:bg-slate-50/80 dark:hover:bg-slate-800/40"
                            style="border-color: var(--theme-border-color);"
                            wire:click="openDrawer({{ $agency->id }})"
                        >
                            <td class="px-4 py-3">
                                <div class="flex min-w-[14rem] items-center gap-3">
                                    <span class="agency-avatar">{{ $agency->ownerInitials() }}</span>
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold" style="color: var(--theme-header-text-color);">{{ $row['display_name'] }}</p>
                                        <p class="truncate text-xs" style="color: var(--theme-muted-text-color);">{{ $owner?->email }}</p>
                                        @if ($isInternal)
                                            <x-ui.badge variant="neutral" class="mt-1">{{ __('Internal') }}</x-ui.badge>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <x-ui.badge :variant="$row['status']['variant'] ?? 'neutral'">{{ $row['status']['label'] ?? '' }}</x-ui.badge>
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-medium" style="color: var(--theme-header-text-color);">{{ $row['plan_details']['name'] ?? '' }}</p>
                                <p class="text-xs" style="color: var(--theme-muted-text-color);">
                                    @if ($row['plan_details']['expires_at'] ?? null)
                                        {{ __('Renews :date', ['date' => $row['plan_details']['expires_at']]) }}
                                    @else
                                        —
                                    @endif
                                </p>
                                @if ($row['manual_grant'] ?? false)
                                    <x-ui.badge variant="primary" class="mt-1">{{ __('Manual') }}</x-ui.badge>
                                @endif
                            </td>
                            <td class="px-4 py-3 font-medium" style="color: var(--theme-header-text-color);">{{ number_format($row['teams']) }}</td>
                            <td class="px-4 py-3 font-medium" style="color: var(--theme-header-text-color);">{{ number_format($row['members']) }}</td>
                            <td class="px-4 py-3" style="color: var(--theme-header-text-color);">
                                {{ $row['credits_remaining'] === null ? __('Unlimited') : number_format((int) $row['credits_remaining']) }}
                            </td>
                            <td class="px-4 py-3 text-xs" style="color: var(--theme-muted-text-color);">{{ optional($row['last_active'])->format('Y-m-d') ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs" style="color: var(--theme-muted-text-color);">{{ $agency->onboardedAt()?->format('Y-m-d') ?? '—' }}</td>
                            <td class="relative px-4 py-3 text-right" wire:click.stop>
                                <div class="agency-actions inline-flex items-center justify-end gap-1">
                                    @if ($canImpersonate)
                                        <x-adminuser::agency-icon-action type="button" icon="fa-solid fa-arrow-up-right-from-square" tone="blue" :title="__('Open portal as owner')" :aria-label="__('Open portal as owner')" x-on:click.stop="document.getElementById('agency-impersonate-{{ $agency->id }}')?.click()" />
                                    @endif
                                    <x-adminuser::agency-icon-action type="button" icon="fa-solid fa-circle-info" tone="orange" :title="__('View details')" :aria-label="__('View details')" wire:click.stop="openDrawer({{ $agency->id }})" />
                                    @if ($authUser?->isSuperAdmin())
                                        <button type="button" class="agency-icon-action agency-icon-action--orange inline-flex h-8 w-8 items-center justify-center rounded" aria-label="{{ __('More actions') }}" x-on:click.stop="rowMenu = rowMenu === {{ $agency->id }} ? null : {{ $agency->id }}">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <div x-cloak x-show="rowMenu === {{ $agency->id }}" x-on:click.outside="rowMenu = null" class="absolute right-4 top-full z-20 mt-1 w-48 rounded-lg border py-1 text-left shadow-lg" style="border-color: var(--theme-border-color); background: var(--theme-surface-base);">
                                            @if ((string) $agency->status === 'suspended')
                                                <button type="button" class="block w-full px-3 py-2 text-left text-sm hover:bg-slate-50 dark:hover:bg-slate-800" wire:click.stop="reactivateAgency({{ $agency->id }})">{{ __('Reactivate') }}</button>
                                            @else
                                                <button type="button" class="block w-full px-3 py-2 text-left text-sm hover:bg-slate-50 dark:hover:bg-slate-800" x-on:click.stop="rowMenu = null; document.getElementById('agency-suspend-{{ $agency->id }}')?.click()">{{ __('Suspend') }}</button>
                                            @endif
                                            <button type="button" class="block w-full border-t px-3 py-2 text-left text-sm text-red-600 hover:bg-red-50 dark:hover:bg-red-950/30" style="border-color: var(--theme-border-color);" x-on:click.stop="rowMenu = null; $wire.prepareDeleteDialog({{ $agency->id }}); document.getElementById('agency-delete-{{ $agency->id }}')?.click()">{{ __('Delete agency') }}</button>
                                        </div>
                                    @endif
                                </div>
                            </td>
                        </tr>

                        @if ($canImpersonate)
                            @include('adminuser::livewire.partials.agencies-impersonate-dialog', ['agency' => $agency, 'owner' => $owner])
                        @endif

                        @if ($authUser?->isSuperAdmin())
                            @include('adminuser::livewire.partials.agencies-suspend-dialog', ['agency' => $agency, 'suspendReasons' => $suspendReasons])
                            @include('adminuser::livewire.partials.agencies-delete-dialog', [
                                'agency' => $agency,
                                'owner' => $owner,
                                'paidBlock' => $paidBlock,
                                'isInternal' => $isInternal,
                                'impactCounts' => $impactAgencyId === $agency->id ? $impactCounts : [],
                            ])
                        @endif
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-12 text-center">
                                <x-ui.empty icon="fa-solid fa-building-user" :title="__('No agencies match these filters.')" :description="__('Clear the search or change status and plan filters.')" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($paginator->hasPages())
            <div class="border-t px-4 py-3" style="border-color: var(--theme-border-color);">{{ $paginator->links() }}</div>
        @endif
    </div>

    @include('adminuser::livewire.partials.agencies-drawer', [
        'drawerAgency' => $drawerAgency,
        'drawerRow' => $drawerRow,
        'teamsForDrawer' => $teamsForDrawer,
        'drawerImpact' => $drawerImpact,
        'authUser' => $authUser,
    ])
</div>