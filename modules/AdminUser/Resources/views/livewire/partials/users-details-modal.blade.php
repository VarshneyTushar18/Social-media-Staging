<div
    x-cloak
    x-show="userDetailsOpen"
    class="fixed inset-0 z-[140] flex items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="user-details-title"
>
    <button type="button" class="absolute inset-0 bg-slate-900/60" x-on:click="closeUserDetails()" aria-label="{{ __('Close') }}"></button>

    <div
        x-ref="userDetailsPanel"
        tabindex="-1"
        class="relative flex max-h-[min(90vh,52rem)] w-full max-w-lg flex-col overflow-hidden rounded-2xl border shadow-2xl outline-none"
        style="background: var(--theme-surface-base); border-color: var(--theme-border-color);"
    >
        <header class="flex shrink-0 items-center gap-3 border-b px-5 py-4" style="border-color: var(--theme-border-color);">
            <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-white" style="background: #7c3aed;">
                <i class="fa-solid fa-user" aria-hidden="true"></i>
            </span>
            <h2 id="user-details-title" class="min-w-0 flex-1 text-lg font-semibold" style="color: var(--theme-header-text-color);">{{ __('View details') }}</h2>
        </header>

        <div class="min-h-0 flex-1 overflow-y-auto">
            <div class="space-y-3 p-5" x-show="userDetailsLoading">
                <div class="h-4 w-2/3 animate-pulse rounded" style="background: color-mix(in srgb, var(--theme-border-color) 40%, transparent);"></div>
                <div class="h-4 w-1/2 animate-pulse rounded" style="background: color-mix(in srgb, var(--theme-border-color) 40%, transparent);"></div>
                <div class="mt-4 h-24 animate-pulse rounded-xl" style="background: color-mix(in srgb, var(--theme-border-color) 25%, transparent);"></div>
            </div>

            <div class="space-y-4 p-5" x-show="userDetailsError && !userDetailsLoading">
                <p class="text-sm text-red-500" x-text="userDetailsError"></p>
            </div>

            <div class="space-y-5 p-5" x-show="userDetails && !userDetailsLoading && !userDetailsError">
                <div class="flex items-center gap-4">
                    <template x-if="userDetails?.avatar_url">
                        <img :src="userDetails.avatar_url" alt="" class="h-14 w-14 shrink-0 rounded-xl object-cover" />
                    </template>
                    <template x-if="!userDetails?.avatar_url">
                        <span
                            class="inline-flex h-14 w-14 shrink-0 items-center justify-center rounded-xl border text-sm font-semibold uppercase"
                            style="border-color: rgba(var(--theme-accent-rgb),0.14); background: rgba(var(--theme-accent-rgb),0.08); color: var(--theme-accent);"
                            x-text="userDetails?.initials || '?'"
                        ></span>
                    </template>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-base font-semibold" style="color: var(--theme-header-text-color);" x-text="displayValue(userDetails?.name)"></p>
                        <div class="mt-0.5 flex items-center gap-1">
                            <p class="min-w-0 truncate text-sm" style="color: var(--theme-muted-text-color);" x-text="displayValue(userDetails?.email)"></p>
                            <button
                                type="button"
                                class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md opacity-70 transition hover:opacity-100"
                                style="color: var(--theme-muted-text-color);"
                                x-show="userDetails?.email"
                                x-on:click="copyDetail(userDetails.email)"
                                :title="@js(__('Copy email'))"
                                :aria-label="@js(__('Copy email'))"
                            >
                                <i class="fa-regular fa-copy text-xs" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <p class="inline-flex rounded-full border px-2.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide" style="border-color: rgba(var(--theme-accent-rgb),0.25); color: var(--theme-accent);" x-text="userDetails?.tag || ''"></p>
                    <span
                        class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide"
                        :class="{
                            'bg-red-500/15 text-red-400': userDetails?.account_status?.variant === 'danger',
                            'bg-emerald-500/15 text-emerald-400': userDetails?.account_status?.variant === 'success',
                        }"
                        x-text="userDetails?.account_status?.label || ''"
                    ></span>
                </div>

                <dl class="space-y-2.5 border-t pt-4 text-sm" style="border-color: var(--theme-border-color);">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.16em]" style="color: var(--theme-muted-text-color);">{{ __('Identity') }}</p>
                    <div class="flex justify-between gap-4">
                        <dt style="color: var(--theme-muted-text-color);">{{ __('User ID') }}</dt>
                        <dd class="flex items-center gap-1 font-medium" style="color: var(--theme-header-text-color);">
                            <span x-text="displayValue(userDetails?.user_id)"></span>
                            <button type="button" class="inline-flex h-6 w-6 items-center justify-center opacity-70 hover:opacity-100" x-show="userDetails?.user_id" x-on:click="copyDetail(userDetails.user_id)" :aria-label="@js(__('Copy user ID'))">
                                <i class="fa-regular fa-copy text-[10px]" aria-hidden="true"></i>
                            </button>
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt style="color: var(--theme-muted-text-color);">{{ __('Username') }}</dt>
                        <dd class="font-medium" style="color: var(--theme-header-text-color);" x-text="displayValue(userDetails?.username)"></dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt style="color: var(--theme-muted-text-color);">{{ __('Email verification') }}</dt>
                        <dd class="font-medium text-right" style="color: var(--theme-header-text-color);">
                            <span x-text="userDetails?.email_verified_label || '-'"></span>
                            <template x-if="userDetails?.email_verified">
                                <span class="block text-xs font-normal" style="color: var(--theme-muted-text-color);" x-text="userDetails.email_verified"></span>
                            </template>
                        </dd>
                    </div>
                </dl>

                <dl class="space-y-2.5 border-t pt-4 text-sm" style="border-color: var(--theme-border-color);">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.16em]" style="color: var(--theme-muted-text-color);">{{ __('Access') }}</p>
                    <div class="flex justify-between gap-4" x-show="userDetails?.access?.admin_role">
                        <dt style="color: var(--theme-muted-text-color);">{{ __('Admin role') }}</dt>
                        <dd class="font-medium" style="color: var(--theme-header-text-color);" x-text="displayValue(userDetails?.access?.admin_role)"></dd>
                    </div>
                    <div class="flex justify-between gap-4" x-show="userDetails?.access?.is_super_admin">
                        <dt style="color: var(--theme-muted-text-color);">{{ __('Super admin') }}</dt>
                        <dd class="font-medium" style="color: var(--theme-header-text-color);">{{ __('Yes') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt style="color: var(--theme-muted-text-color);">{{ __('Two-factor auth') }}</dt>
                        <dd class="font-medium" style="color: var(--theme-header-text-color);" x-text="userDetails?.access?.two_factor_enabled ? @js(__('Enabled')) : @js(__('Disabled'))"></dd>
                    </div>
                </dl>

                <div x-show="userDetails?.agency_workspace" class="space-y-3 border-t pt-4" style="border-color: var(--theme-border-color);">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.16em]" style="color: var(--theme-muted-text-color);">{{ __('Agency workspace') }}</p>
                    <div
                        class="flex items-start gap-4 rounded-xl border p-4"
                        style="border-color: var(--theme-border-color); background: color-mix(in srgb, var(--theme-border-color) 12%, transparent);"
                    >
                        <span class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-xl text-white" style="background: #2f6fdd;">
                            <i class="fa-solid fa-building" aria-hidden="true"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <p class="truncate text-base font-semibold" style="color: var(--theme-header-text-color);" x-text="displayValue(userDetails?.agency_workspace?.name)"></p>
                                <span
                                    class="inline-flex shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase"
                                    :class="{
                                        'bg-emerald-500/15 text-emerald-400': userDetails?.agency_workspace?.status?.variant === 'success',
                                        'bg-slate-500/15 text-slate-400': userDetails?.agency_workspace?.status?.variant === 'neutral',
                                    }"
                                    x-text="userDetails?.agency_workspace?.status?.label || ''"
                                ></span>
                            </div>
                            <p class="mt-1 text-sm" style="color: var(--theme-muted-text-color);">
                                {{ __('Last active') }}: <span x-text="displayValue(userDetails?.agency_workspace?.last_active)"></span>
                            </p>
                        </div>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-3">
                        <div class="rounded-xl border p-3" style="border-color: var(--theme-border-color);">
                            <p class="text-xs" style="color: var(--theme-muted-text-color);">{{ __('Total projects') }}</p>
                            <p class="mt-1 text-2xl font-bold" style="color: var(--theme-header-text-color);" x-text="userDetails?.agency_workspace?.projects_count ?? 0"></p>
                        </div>
                        <div class="rounded-xl border p-3" style="border-color: var(--theme-border-color);">
                            <p class="text-xs" style="color: var(--theme-muted-text-color);">{{ __('Total teams') }}</p>
                            <p class="mt-1 text-2xl font-bold" style="color: var(--theme-header-text-color);" x-text="userDetails?.agency_workspace?.teams_count ?? 0"></p>
                        </div>
                        <div class="rounded-xl border p-3" style="border-color: var(--theme-border-color);">
                            <p class="text-xs" style="color: var(--theme-muted-text-color);">{{ __('Total members') }}</p>
                            <p class="mt-1 text-2xl font-bold" style="color: var(--theme-header-text-color);" x-text="userDetails?.agency_workspace?.members_count ?? 0"></p>
                        </div>
                    </div>
                </div>

                <dl class="space-y-2.5 border-t pt-4 text-sm" style="border-color: var(--theme-border-color);" x-show="userDetails?.type === 'owner' || (userDetails?.plan && userDetails?.tag === @js(__('USER')))">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.16em]" style="color: var(--theme-muted-text-color);">{{ __('Plan & billing') }}</p>
                    <div class="flex justify-between gap-4" x-show="userDetails?.type === 'owner' || userDetails?.plan">
                        <dt style="color: var(--theme-muted-text-color);">{{ __('Plan') }}</dt>
                        <dd class="font-medium" style="color: var(--theme-header-text-color);" x-text="displayValue(userDetails?.plan)"></dd>
                    </div>
                    <div class="flex justify-between gap-4" x-show="userDetails?.plan_status?.label">
                        <dt style="color: var(--theme-muted-text-color);">{{ __('Plan status') }}</dt>
                        <dd class="font-medium" style="color: var(--theme-header-text-color);" x-text="displayValue(userDetails?.plan_status?.label)"></dd>
                    </div>
                    <div class="flex justify-between gap-4" x-show="userDetails?.type === 'owner' || userDetails?.plan_expiry !== undefined">
                        <dt style="color: var(--theme-muted-text-color);">{{ __('Plan expiry') }}</dt>
                        <dd class="font-medium" style="color: var(--theme-header-text-color);" x-text="userDetails?.plan_expiry ? userDetails.plan_expiry : @js(__('No expiry set'))"></dd>
                    </div>
                    <div class="flex justify-between gap-4" x-show="userDetails?.plan_started_at">
                        <dt style="color: var(--theme-muted-text-color);">{{ __('Plan started') }}</dt>
                        <dd class="font-medium" style="color: var(--theme-header-text-color);" x-text="displayValue(userDetails?.plan_started_at)"></dd>
                    </div>
                    <div class="flex justify-between gap-4" x-show="userDetails?.next_plan">
                        <dt style="color: var(--theme-muted-text-color);">{{ __('Next plan') }}</dt>
                        <dd class="font-medium" style="color: var(--theme-header-text-color);" x-text="displayValue(userDetails?.next_plan)"></dd>
                    </div>
                    <div class="flex justify-between gap-4" x-show="userDetails?.subscription">
                        <dt style="color: var(--theme-muted-text-color);">{{ __('Subscription') }}</dt>
                        <dd class="text-right font-medium" style="color: var(--theme-header-text-color);">
                            <span x-text="userDetails?.subscription?.label || '-'"></span>
                            <template x-if="userDetails?.subscription?.changed_at">
                                <span class="block text-xs font-normal" style="color: var(--theme-muted-text-color);" x-text="userDetails.subscription.changed_at"></span>
                            </template>
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4" x-show="userDetails?.credit_balance !== null && userDetails?.credit_balance !== undefined">
                        <dt style="color: var(--theme-muted-text-color);">{{ __('Credit balance') }}</dt>
                        <dd class="font-medium" style="color: var(--theme-header-text-color);" x-text="displayValue(userDetails?.credit_balance)"></dd>
                    </div>
                    <div class="flex justify-between gap-4" x-show="userDetails?.type === 'owner' || userDetails?.created_at">
                        <dt style="color: var(--theme-muted-text-color);">{{ __('Account created') }}</dt>
                        <dd class="font-medium" style="color: var(--theme-header-text-color);" x-text="displayValue(userDetails?.created_at)"></dd>
                    </div>
                </dl>

                <dl class="space-y-2.5 border-t pt-4 text-sm" style="border-color: var(--theme-border-color);" x-show="userDetails?.type === 'member' && userDetails?.tag === @js(__('TEAM MEMBER'))">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.16em]" style="color: var(--theme-muted-text-color);">{{ __('Team membership') }}</p>
                    <div class="flex justify-between gap-4">
                        <dt style="color: var(--theme-muted-text-color);">{{ __('Agency') }}</dt>
                        <dd class="font-medium text-right" style="color: var(--theme-header-text-color);" x-text="displayValue(userDetails?.agency)"></dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt style="color: var(--theme-muted-text-color);">{{ __('Project') }}</dt>
                        <dd class="font-medium text-right" style="color: var(--theme-header-text-color);" x-text="displayValue(userDetails?.project)"></dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt style="color: var(--theme-muted-text-color);">{{ __('Team') }}</dt>
                        <dd class="font-medium text-right" style="color: var(--theme-header-text-color);" x-text="displayValue(userDetails?.team)"></dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt style="color: var(--theme-muted-text-color);">{{ __('Added to team') }}</dt>
                        <dd class="font-medium" style="color: var(--theme-header-text-color);" x-text="displayValue(userDetails?.added_at)"></dd>
                    </div>
                </dl>

                <dl class="space-y-2.5 border-t pt-4 text-sm" style="border-color: var(--theme-border-color);" x-show="userDetails?.referral?.code || userDetails?.referral?.referred_by">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.16em]" style="color: var(--theme-muted-text-color);">{{ __('Referral') }}</p>
                    <div class="flex justify-between gap-4" x-show="userDetails?.referral?.code">
                        <dt style="color: var(--theme-muted-text-color);">{{ __('Referral code') }}</dt>
                        <dd class="font-medium" style="color: var(--theme-header-text-color);" x-text="displayValue(userDetails?.referral?.code)"></dd>
                    </div>
                    <div class="flex justify-between gap-4" x-show="userDetails?.referral?.referred_by">
                        <dt style="color: var(--theme-muted-text-color);">{{ __('Referred by') }}</dt>
                        <dd class="text-right font-medium" style="color: var(--theme-header-text-color);" x-text="displayValue(userDetails?.referral?.referred_by)"></dd>
                    </div>
                </dl>

                <div x-show="userDetails?.member_teams?.length > 0" class="border-t pt-4" style="border-color: var(--theme-border-color);">
                    <p class="text-xs font-semibold uppercase tracking-wide" style="color: var(--theme-muted-text-color);">{{ __('Also a member of') }}</p>
                    <ul class="mt-2 space-y-2">
                        <template x-for="(row, index) in userDetails.member_teams" :key="index">
                            <li class="rounded-lg border px-3 py-2 text-sm" style="border-color: var(--theme-border-color);">
                                <p class="font-medium" style="color: var(--theme-header-text-color);" x-text="displayValue(row.team)"></p>
                                <p class="mt-0.5 text-xs" style="color: var(--theme-muted-text-color);">
                                    <span x-text="displayValue(row.agency)"></span>
                                    <span aria-hidden="true"> · </span>
                                    <span x-text="displayValue(row.project)"></span>
                                    <span aria-hidden="true"> · </span>
                                    <span x-text="displayValue(row.added_at)"></span>
                                </p>
                            </li>
                        </template>
                    </ul>
                </div>
            </div>
        </div>

        <footer class="flex shrink-0 justify-end border-t px-5 py-4" style="border-color: var(--theme-border-color);">
            <x-ui.button type="button" variant="outline" x-on:click="closeUserDetails()">{{ __('Close') }}</x-ui.button>
        </footer>
    </div>
</div>