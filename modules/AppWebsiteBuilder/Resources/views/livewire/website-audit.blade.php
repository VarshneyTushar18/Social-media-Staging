<div class="space-y-6">
    @include('appwebsitebuilder::partials.website-builder-session-toasts')

    @php
        $projectName = $project?->name ?? __('Project');
    @endphp

    <x-ui.sub-header
        :eyebrow="$projectName.' / '.__('Website Builder')"
        :title="__('Website audit')"
        :description="__('Enter a site URL and get feedback on what is correct and what to improve.')"
    />

    <x-ui.card class="space-y-5 p-6 sm:p-8">
        <div wire:loading.class="pointer-events-none opacity-50" wire:target="runWebsiteAudit" class="max-w-xl space-y-4 transition-opacity duration-200">
            <x-ui.input
                wire:model="auditUrl"
                :label="__('Website URL')"
                placeholder="https://example.com"
                autocomplete="off"
                wire:loading.attr="disabled"
                wire:target="runWebsiteAudit"
            />
            @error('auditUrl')
                <p class="text-sm font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror

            <x-ui.button
                type="button"
                wire:click="runWebsiteAudit"
                wire:loading.attr="disabled"
                wire:target="runWebsiteAudit"
                class="min-w-[12rem]"
            >
                <span wire:loading.remove wire:target="runWebsiteAudit">
                    <i class="fa-solid fa-wand-magic-sparkles mr-2 text-[11px]"></i>
                    {{ __('Run audit') }}
                </span>
                <span wire:loading.flex wire:target="runWebsiteAudit" class="inline-flex items-center gap-2">
                    <x-ui.spinner size="sm" tone="white" />
                    {{ __('Please wait…') }}
                </span>
            </x-ui.button>
        </div>

        @include('appwebsitebuilder::partials.audit-run-progress-panel', ['wireTarget' => 'runWebsiteAudit'])
    </x-ui.card>

    @if (is_array($auditResult))
        @include('appwebsitebuilder::partials.audit-result-report', [
            'auditResult' => $auditResult,
            'auditRunId' => $auditRunId,
            'sectionId' => 'website-audit-report',
            'generatedAt' => $auditReportGeneratedAt ?? null,
            'showClose' => true,
            'closeAction' => 'closeAuditReport',
        ])
    @endif

    <x-ui.card class="space-y-4 p-6 sm:p-8">
        <h2 class="text-base font-semibold" style="color: var(--theme-header-text-color);">{{ __('Audit history') }}</h2>
        @if (count($auditHistory ?? []) === 0)
            <p class="text-sm" style="color: var(--theme-muted-text-color);">{{ __('Past audits for this project will appear here after you run an audit.') }}</p>
        @else
            <ul
                class="divide-y"
                style="border-color: rgba(var(--theme-border-color-rgb), 0.4);"
                x-data="{ openMenuId: null }"
                x-on:keydown.escape.window="openMenuId = null"
                x-on:click.outside="openMenuId = null"
            >
                @foreach ($auditHistory as $entry)
                    @php
                        $historyRunId = (int) $entry['run_id'];
                    @endphp
                    <li
                        wire:key="audit-history-{{ $historyRunId }}"
                        class="flex flex-col gap-3 py-4 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="min-w-0 flex-1">
                            <p class="break-all text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ $entry['target_label'] }}</p>
                            <p class="mt-1 text-xs" style="color: var(--theme-muted-text-color);">
                                {{ ! empty($entry['used_ai']) ? __('AI review') : __('Checklist review') }}
                                @if (! empty($entry['created_at']))
                                    · {{ $entry['created_at'] }}
                                @endif
                            </p>
                        </div>
                        <div class="flex shrink-0 items-center gap-4">
                            <div class="text-right">
                                <p class="text-xl font-bold tabular-nums" style="color: var(--theme-accent);">{{ (int) ($entry['score'] ?? 0) }}</p>
                                <p class="text-[10px] font-semibold uppercase tracking-wide" style="color: var(--theme-muted-text-color);">{{ __('Score') }}</p>
                            </div>
                            <div
                                wire:key="audit-history-actions-{{ $historyRunId }}"
                                class="relative inline-block text-left"
                                x-bind:class="openMenuId === {{ $historyRunId }} ? 'z-[60]' : 'z-0'"
                            >
                                <x-ui.button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    x-on:click.stop="openMenuId = openMenuId === {{ $historyRunId }} ? null : {{ $historyRunId }}"
                                >
                                    {{ __('Actions') }}
                                    <i class="fa-solid fa-chevron-down text-[10px]"></i>
                                </x-ui.button>

                                <div
                                    x-cloak
                                    x-show="openMenuId === {{ $historyRunId }}"
                                    x-transition.origin.top.right
                                    x-on:click.stop
                                    class="absolute right-0 z-50 mt-2 w-max min-w-[11rem] overflow-hidden rounded-[1.1rem] border p-1.5 shadow-[0_18px_38px_-18px_rgba(15,23,42,0.22)]"
                                    style="border-color: color-mix(in srgb, var(--theme-border-color) 78%, transparent 22%); background-color: var(--theme-surface-base);"
                                >
                                    <x-ui.dropdown-menu-item
                                        icon="fa-solid fa-eye"
                                        wire:click="loadAuditRun({{ $historyRunId }})"
                                        x-on:click="openMenuId = null"
                                        :close="false"
                                    >
                                        {{ __('View report') }}
                                    </x-ui.dropdown-menu-item>
                                    <x-ui.dropdown-menu-item
                                        icon="fa-solid fa-download"
                                        :href="route('portal.agents.website.audit.download', $historyRunId)"
                                        x-on:click="openMenuId = null"
                                        :close="false"
                                    >
                                        {{ __('Download PDF') }}
                                    </x-ui.dropdown-menu-item>
                                    <x-ui.dropdown-menu-divider />
                                    <x-ui.dropdown-menu-item
                                        icon="fa-solid fa-trash-can"
                                        variant="danger"
                                        wire:click="openDeleteAuditModal({{ $historyRunId }})"
                                        x-on:click="openMenuId = null"
                                        :close="false"
                                    >
                                        {{ __('Delete') }}
                                    </x-ui.dropdown-menu-item>
                                </div>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.card>

    @if ($deleteAuditModalOpen)
        <div
            class="fixed inset-0 z-[120] flex items-end justify-center overflow-y-auto p-4 sm:items-center sm:p-6"
            wire:keydown.escape.window="closeDeleteAuditModal"
        >
            <div
                class="absolute inset-0 bg-white/55 backdrop-blur-[6px] dark:bg-slate-950/55"
                wire:click="closeDeleteAuditModal"
            ></div>

            <div class="relative w-full max-w-[26rem]" wire:click.stop>
                <div
                    class="overflow-hidden rounded-[1.15rem] border shadow-[0_32px_80px_-34px_rgba(15,23,42,0.32)]"
                    style="border-color: color-mix(in srgb, var(--theme-border-color) 58%, transparent); background-color: var(--theme-surface-overlay);"
                >
                    <div
                        class="flex items-start justify-between gap-4 border-b px-5 py-4 sm:px-6 sm:py-5"
                        style="border-color: color-mix(in srgb, var(--theme-border-color) 52%, transparent);"
                    >
                        <div class="min-w-0">
                            <h3 class="text-[1.05rem] font-semibold tracking-[-0.02em]" style="color: var(--theme-header-text-color);">
                                {{ __('Delete audit report?') }}
                            </h3>
                            <p class="mt-2 text-[15px] leading-7" style="color: var(--theme-muted-text-color);">
                                {{ __('This will permanently remove the audit for') }}
                                <span class="break-all font-semibold" style="color: var(--theme-header-text-color);">{{ $deleteAuditLabel }}</span>.
                                {{ __('This cannot be undone.') }}
                            </p>
                        </div>

                        <button type="button" style="color: var(--theme-muted-text-color);" wire:click="closeDeleteAuditModal">
                            <i class="fa-solid fa-xmark text-lg"></i>
                        </button>
                    </div>

                    <div
                        class="border-t px-5 py-4 sm:px-6"
                        style="border-color: color-mix(in srgb, var(--theme-border-color) 52%, transparent); background-color: color-mix(in srgb, var(--theme-surface-base) 72%, transparent);"
                    >
                        <div class="flex items-center justify-end gap-3">
                            <x-ui.button type="button" variant="outline" wire:click="closeDeleteAuditModal">
                                <i class="fa-solid fa-xmark"></i>
                                {{ __('Cancel') }}
                            </x-ui.button>
                            <x-ui.button
                                type="button"
                                variant="danger"
                                wire:click="deleteAuditRun"
                                wire:loading.attr="disabled"
                                wire:target="deleteAuditRun"
                            >
                                <span wire:loading.remove wire:target="deleteAuditRun">
                                    <i class="fa-solid fa-trash-can"></i>
                                    {{ __('Delete report') }}
                                </span>
                                <span wire:loading wire:target="deleteAuditRun">{{ __('Deleting…') }}</span>
                            </x-ui.button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
