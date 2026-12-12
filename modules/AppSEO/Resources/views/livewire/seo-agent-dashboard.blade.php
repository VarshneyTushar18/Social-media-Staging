<div class="space-y-6 min-w-0">
    @php
        $projectName = $project?->name ?? __('Project');
    @endphp

    <div class="min-w-0 scroll-mt-[calc(var(--app-shell-header-height,79px)+0.75rem)] pt-2 sm:pt-3">
        <x-ui.sub-header
            :eyebrow="$projectName.' / '.__('SEO')"
            :title="__('SEO health check')"
            :description="__('On-demand SEO health check for any URL. Saved Sites uses a separate automatic weekly check and does not appear here.')"
        />
    </div>

    @if (session('success'))
        <x-ui.alert variant="success" :description="session('success')" inline />
    @endif

    <x-ui.card class="relative p-6 sm:p-8 space-y-4">
        <div wire:loading.class="pointer-events-none opacity-50" wire:target="runSeoAudit" class="space-y-4 transition-opacity duration-200">
            <x-ui.input
                wire:model="auditUrl"
                :label="__('Website URL')"
                placeholder="https://example.com"
                autocomplete="off"
                wire:loading.attr="disabled"
                wire:target="runSeoAudit"
            />
            @error('auditUrl')
                <p class="text-sm font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror
            <p class="text-sm" style="color: var(--theme-muted-text-color);">
                {{ __('AI cost: :credits per successful run.', ['credits' => $aiCostLabel]) }}
                @if ($aiRunsRemaining)
                    · {{ $aiRunsRemaining }}
                @endif
                @if ($nonAiRemaining)
                    · {{ $nonAiRemaining }}
                @endif
            </p>
            <label class="flex cursor-pointer items-center gap-2 text-sm" style="color: var(--theme-muted-text-color);">
                <input type="checkbox" wire:model.live="forceFreshAudit" class="rounded border-slate-300 text-[var(--theme-accent)] focus:ring-[var(--theme-accent)]" wire:loading.attr="disabled" wire:target="runSeoAudit" />
                {{ __('Run fresh audit (new scan, may use a credit)') }}
            </label>
            <x-ui.button type="button" wire:click="runSeoAudit" wire:loading.attr="disabled" wire:target="runSeoAudit" class="min-w-[12rem]">
                <span wire:loading.remove wire:target="runSeoAudit">
                    <i class="fa-solid fa-heart-pulse mr-2 text-[11px]"></i>
                    {{ __('Run health check') }}
                </span>
                <span wire:loading.flex wire:target="runSeoAudit" class="inline-flex items-center gap-2">
                    <x-ui.spinner size="sm" tone="white" />
                    {{ __('Please wait…') }}
                </span>
            </x-ui.button>
        </div>

        @include('appwebsitebuilder::partials.audit-run-progress-panel', ['wireTarget' => 'runSeoAudit'])
    </x-ui.card>

    @if (is_array($auditResult))
        <div wire:loading.class="pointer-events-none opacity-40" wire:target="runSeoAudit" class="transition-opacity duration-200">
        @include('appwebsitebuilder::partials.audit-result-report', [
            'auditResult' => $auditResult,
            'auditRunId' => $auditRunId,
            'sectionId' => 'seo-audit-report',
            'generatedAt' => $auditReportGeneratedAt,
            'showClose' => true,
            'closeAction' => 'clearAuditReport',
        ])
        </div>
    @endif

    <x-ui.card class="p-6 sm:p-8 space-y-4">
        <h2 class="text-base font-semibold" style="color: var(--theme-header-text-color);">{{ __('Audit history') }}</h2>
        @if (count($auditHistory ?? []) === 0)
            <p class="text-sm" style="color: var(--theme-muted-text-color);">
                {{ __('Past health checks for this project will appear here after you run an audit.') }}
            </p>
        @else
            <ul
                class="divide-y"
                style="border-color: rgba(var(--theme-border-color-rgb), 0.4);"
            >
                @foreach ($auditHistory as $entry)
                    @php
                        $historyRunId = (int) ($entry['run_id'] ?? 0);
                        $historyScore = (int) ($entry['score'] ?? 0);
                        $scoreColor = $historyScore >= 75 ? 'text-emerald-600' : ($historyScore >= 50 ? 'text-amber-600' : 'text-rose-600');
                        $isActive = $historyRunId > 0 && (int) ($auditRunId ?? 0) === $historyRunId;
                    @endphp
                    <li
                        wire:key="hist-{{ $historyRunId }}"
                        class="flex flex-col gap-2 py-3 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between {{ $isActive ? 'rounded-lg bg-[color-mix(in_srgb,var(--theme-accent)_8%,transparent)] px-2 -mx-2' : '' }}"
                    >
                        <div class="min-w-0">
                            <p class="break-all text-sm font-semibold" style="color: var(--theme-header-text-color);">
                                {{ e((string) ($entry['target_label'] ?? __('Website'))) }}
                            </p>
                            <p class="mt-0.5 text-xs" style="color: var(--theme-muted-text-color);">
                                {{ ! empty($entry['used_ai']) ? __('AI review') : __('Checklist review') }}
                                @if (! empty($entry['created_at']))
                                    · {{ $entry['created_at'] }}
                                @endif
                            </p>
                        </div>
                        <div class="flex shrink-0 items-center gap-3">
                            <div class="text-right">
                                <p class="text-xl font-bold tabular-nums {{ $scoreColor }}">{{ $historyScore }}</p>
                                <p class="text-[10px] font-semibold uppercase tracking-wide" style="color: var(--theme-muted-text-color);">{{ __('Score') }}</p>
                            </div>
                            @if ($historyRunId > 0)
                                <x-ui.button
                                    :href="route('portal.agents.seo.dashboard', ['run' => $historyRunId])"
                                    variant="outline"
                                    size="sm"
                                    wire:navigate
                                >
                                    {{ __('View report') }}
                                </x-ui.button>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.card>
</div>