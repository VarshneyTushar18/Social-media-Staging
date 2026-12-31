{{-- Expects parent Alpine scope: profileOpen, memberProfile, closeMemberProfile() --}}
@php
    $panelStyle = 'border-color: color-mix(in srgb, var(--theme-border-color) 58%, transparent); background-color: var(--theme-surface-overlay);';
    $statBoxStyle = 'border-color: rgba(var(--theme-border-color-rgb), 0.45); background-color: color-mix(in srgb, var(--theme-border-color) 12%, var(--theme-surface-overlay));';
@endphp
<template x-teleport="body">
    <div
        x-cloak
        x-show="profileOpen && memberProfile"
        data-ui-modal-layer
        class="fixed inset-0 flex items-center justify-center overflow-hidden p-4 sm:p-6"
        style="position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 9999; width: 100%; height: 100%; min-height: 100vh; min-height: 100dvh;"
        x-on:keydown.escape.window="closeMemberProfile()"
        role="dialog"
        aria-modal="true"
    >
        <div
            class="absolute inset-0 bg-white/55 backdrop-blur-[6px] dark:bg-slate-950/75"
            style="top: 0; right: 0; bottom: 0; left: 0; min-height: 100vh; min-height: 100dvh;"
            x-on:click="closeMemberProfile()"
        ></div>

        <div
            x-show="profileOpen && memberProfile"
            x-transition.opacity
            class="relative z-[1] w-full max-w-[26rem]"
            x-on:click.stop
        >
            <div
                class="isolate overflow-hidden rounded-[1.35rem] border bg-white shadow-[0_32px_80px_-34px_rgba(15,23,42,0.32)] dark:bg-[#182235]"
                style="{{ $panelStyle }}"
            >
                <div class="px-5 pb-2 pt-6 sm:px-6">
                    <h3 class="text-lg font-semibold tracking-[-0.02em] text-slate-950 dark:text-white" x-text="memberProfile?.name || ''"></h3>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400" x-text="memberProfile?.context_label || ''"></p>
                </div>

                <div class="px-5 py-4 sm:px-6">
                    <div class="grid grid-cols-3 gap-2">
                        <h4 class="sr-only">{{ __('Credits') }}</h4>
                        <div class="rounded-xl border px-2 py-3 text-center sm:px-3" style="{{ $statBoxStyle }}">
                            <p class="text-[11px] font-semibold uppercase tracking-[0.12em]" style="color: var(--theme-muted-text-color);">{{ __('Given') }}</p>
                            <p class="mt-1 text-xl font-semibold tabular-nums" style="color: var(--theme-header-text-color);">
                                <template x-if="memberProfile?.credits_unlimited">
                                    <span>{{ __('Unlimited') }}</span>
                                </template>
                                <template x-if="! memberProfile?.credits_unlimited">
                                    <span x-text="memberProfile?.credits_given_formatted || '0'"></span>
                                </template>
                            </p>
                        </div>
                        <div class="rounded-xl border px-2 py-3 text-center sm:px-3" style="{{ $statBoxStyle }}">
                            <p class="text-[11px] font-semibold uppercase tracking-[0.12em]" style="color: var(--theme-muted-text-color);">{{ __('Used') }}</p>
                            <p class="mt-1 text-xl font-semibold tabular-nums" style="color: var(--theme-header-text-color);" x-text="memberProfile?.credits_used_formatted || '0'"></p>
                        </div>
                        <div class="rounded-xl border px-2 py-3 text-center sm:px-3" style="{{ $statBoxStyle }}">
                            <p class="text-[11px] font-semibold uppercase tracking-[0.12em]" style="color: var(--theme-muted-text-color);">{{ __('Remaining') }}</p>
                            <p class="mt-1 text-xl font-semibold tabular-nums" style="color: var(--theme-header-text-color);">
                                <template x-if="memberProfile?.credits_unlimited">
                                    <span>{{ __('Unlimited') }}</span>
                                </template>
                                <template x-if="! memberProfile?.credits_unlimited">
                                    <span x-text="memberProfile?.credits_remaining_formatted || '0'"></span>
                                </template>
                            </p>
                        </div>
                    </div>

                    <div class="mt-4 h-2 overflow-hidden rounded-full" style="background: color-mix(in srgb, var(--theme-border-color) 35%, var(--theme-surface-overlay));">
                        <div
                            class="h-full rounded-full transition-[width] duration-300"
                            style="background: var(--theme-accent);"
                            :style="'width: ' + (memberProfile?.credits_progress ?? 0) + '%'"
                        ></div>
                    </div>
                </div>

                <dl class="space-y-3 border-t px-5 py-5 text-sm sm:px-6" style="border-color: color-mix(in srgb, var(--theme-border-color) 52%, transparent);">
                    <div class="flex items-center justify-between gap-4">
                        <dt style="color: var(--theme-muted-text-color);">{{ __('Email') }}</dt>
                        <dd class="truncate text-right font-medium" style="color: var(--theme-header-text-color);" x-text="memberProfile?.email || '—'"></dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt style="color: var(--theme-muted-text-color);">{{ __('Status') }}</dt>
                        <dd class="font-medium" style="color: var(--theme-header-text-color);" x-text="memberProfile?.status_label || ''"></dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt style="color: var(--theme-muted-text-color);">{{ __('Joined') }}</dt>
                        <dd class="font-medium" style="color: var(--theme-header-text-color);" x-text="memberProfile?.joined_label || '—'"></dd>
                    </div>
                </dl>

                <div class="border-t px-5 py-4 sm:px-6" style="border-color: color-mix(in srgb, var(--theme-border-color) 52%, transparent); background-color: color-mix(in srgb, var(--theme-border-color) 10%, var(--theme-surface-overlay));">
                    <button
                        type="button"
                        class="inline-flex min-h-11 w-full items-center justify-center rounded-xl px-4 text-sm font-semibold transition hover:brightness-105"
                        style="background: var(--theme-accent); color: var(--theme-accent-contrast, #0f172a);"
                        x-on:click="closeMemberProfile()"
                    >
                        {{ __('Close') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>