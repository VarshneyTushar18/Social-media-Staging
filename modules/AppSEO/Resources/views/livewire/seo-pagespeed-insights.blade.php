<div class="space-y-6 min-w-0">
    @php
        $projectName = $project?->name ?? __('Project');
    @endphp

    <x-ui.sub-header
        :eyebrow="$projectName.' / '.__('SEO')"
        :title="__('PageSpeed Insights')"
        :description="__('Chrome real-user vitals plus a Lighthouse lab test. This is on-demand PageSpeed only — not the automatic weekly health score on Saved Sites.')"
    />

    @unless ($pageSpeedConfigured)
        <x-ui.alert
            variant="warning"
            inline
            :description="__('Add the PageSpeed Insights API key under Admin → AI Settings → SEO integrations to enable tests.')"
        />
    @endunless

    <x-ui.card class="p-6 sm:p-8 space-y-5">
        <div class="grid gap-5 lg:grid-cols-[1fr_auto] lg:items-end">
            <div class="space-y-4">
                <x-ui.input wire:model="auditUrl" :label="__('Page URL')" placeholder="https://yoursite.com/page" autocomplete="off" />
                @error('auditUrl')
                    <p class="text-sm font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
                <label class="inline-flex items-center gap-2 text-sm" style="color: var(--theme-muted-text-color);">
                    <input type="checkbox" class="h-4 w-4 rounded border-slate-300" wire:model="forceFresh">
                    <span>{{ __('Run a new lab test instead of using the last 12 hours for this URL') }}</span>
                </label>
            </div>
            <x-ui.button type="button" wire:click="runPageSpeedTest" wire:loading.attr="disabled" wire:target="runPageSpeedTest" class="w-full lg:w-auto min-w-[11rem]">
                <span wire:loading.remove wire:target="runPageSpeedTest">
                    <i class="fa-solid fa-play mr-2 text-[11px]"></i>
                    {{ __('Analyze page') }}
                </span>
                <span wire:loading.flex wire:target="runPageSpeedTest" class="inline-flex items-center gap-2">
                    <x-ui.spinner size="sm" tone="white" />
                    {{ __('Running Lighthouse…') }}
                </span>
            </x-ui.button>
        </div>
        <p class="text-xs leading-relaxed" style="color: var(--theme-muted-text-color);">
            {{ __('Google PageSpeed Insights: Chrome field data (stable) + one Lighthouse lab run (can vary). Repeating the same URL reuses your last result for 12 hours unless you request a new test.') }}
        </p>
    </x-ui.card>

    @if (is_array($reports))
        @if ($usedCachedRun)
            <x-ui.alert
                variant="info"
                inline
                :description="__('Showing your saved result for this URL from the last 12 hours. Check “new lab test” if you need a fresh Lighthouse run.')"
            />
        @endif
        @php
            $mobileReport = is_array($reports['mobile'] ?? null) ? $reports['mobile'] : null;
            $desktopReport = is_array($reports['desktop'] ?? null) ? $reports['desktop'] : null;
            $activeReport = is_array($reports[$strategy] ?? null) ? $reports[$strategy] : ($mobileReport ?? $desktopReport);
            $scoreOf = static function (?array $item): ?int {
                $value = $item['categories']['performance'] ?? null;

                return is_numeric($value) ? (int) $value : null;
            };
            $scoreTone = static function (?int $score): string {
                if ($score === null) {
                    return '#94a3b8';
                }

                return $score >= 90 ? '#22c55e' : ($score >= 50 ? '#f59e0b' : '#ef4444');
            };
        @endphp

        <div class="grid gap-3 sm:grid-cols-2">
            @foreach ([
                'mobile' => ['label' => __('Mobile'), 'icon' => 'fa-mobile-screen', 'report' => $mobileReport],
                'desktop' => ['label' => __('Desktop'), 'icon' => 'fa-desktop', 'report' => $desktopReport],
            ] as $key => $device)
                @php
                    $deviceScore = $scoreOf($device['report']);
                    $isActive = $strategy === $key;
                @endphp
                <button
                    type="button"
                    wire:click="$set('strategy', '{{ $key }}')"
                    @disabled($device['report'] === null)
                    class="rounded-2xl border px-4 py-4 text-left transition {{ $isActive ? 'shadow-[0_16px_40px_-28px_rgba(15,23,42,0.35)]' : '' }}"
                    style="border-color: {{ $isActive ? 'rgba(var(--theme-accent-rgb), 0.55)' : 'rgba(var(--theme-border-color-rgb), 0.55)' }}; background: {{ $isActive ? 'rgba(var(--theme-accent-rgb), 0.08)' : 'var(--theme-surface-base)' }};"
                >
                    <div class="flex items-center justify-between gap-3">
                        <span class="inline-flex items-center gap-2 text-sm font-semibold" style="color: var(--theme-header-text-color);">
                            <i class="fa-solid {{ $device['icon'] }}" style="color: var(--theme-accent);"></i>
                            {{ $device['label'] }}
                        </span>
                        <span class="text-3xl font-bold tabular-nums" style="color: {{ $scoreTone($deviceScore) }};">
                            {{ $deviceScore ?? '—' }}
                        </span>
                    </div>
                    <p class="mt-2 text-xs" style="color: var(--theme-muted-text-color);">
                        @if ($device['report'] === null)
                            {{ __('No result for this device') }}
                        @else
                            {{ __('Performance score') }} · {{ __('tap to view full report') }}
                        @endif
                    </p>
                </button>
            @endforeach
        </div>

        @if (is_array($activeReport))
            @include('appwebsitebuilder::partials.pagespeed-result-report', ['report' => $activeReport])
        @endif
    @elseif ($pageSpeedConfigured && count($runHistory ?? []) === 0)
        <x-ui.card class="p-8 text-center">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl" style="background: rgba(var(--theme-accent-rgb), 0.12); color: var(--theme-accent);">
                <i class="fa-solid fa-gauge-high text-2xl"></i>
            </div>
            <h2 class="mt-4 text-lg font-semibold" style="color: var(--theme-header-text-color);">{{ __('See how fast your page feels') }}</h2>
            <p class="mx-auto mt-2 max-w-md text-sm" style="color: var(--theme-muted-text-color);">
                {{ __('Enter a URL above to get Mobile and Desktop performance, accessibility, SEO, and a prioritized fix list you can share with your team.') }}
            </p>
        </x-ui.card>
    @endif

    <x-ui.card class="p-6 sm:p-8 space-y-4">
        <div>
            <h2 class="text-base font-semibold" style="color: var(--theme-header-text-color);">{{ __('Your PageSpeed history') }}</h2>
            <p class="mt-1 text-sm" style="color: var(--theme-muted-text-color);">
                {{ __('Saved for this account only. Other members keep their own searches.') }}
            </p>
        </div>
        @if (count($runHistory ?? []) === 0)
            <p class="text-sm" style="color: var(--theme-muted-text-color);">
                {{ __('Runs you analyze will appear here so you can reopen Mobile and Desktop scores later.') }}
            </p>
        @else
            <ul class="divide-y" style="border-color: rgba(var(--theme-border-color-rgb), 0.4);">
                @foreach ($runHistory as $entry)
                    @php
                        $historyRunId = (int) ($entry['run_id'] ?? 0);
                        $isActive = $historyRunId > 0 && (int) ($runId ?? 0) === $historyRunId;
                        $mobileScore = $entry['mobile_score'] ?? null;
                        $desktopScore = $entry['desktop_score'] ?? null;
                    @endphp
                    <li
                        wire:key="psi-hist-{{ $historyRunId }}"
                        class="flex flex-col gap-3 py-3 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between {{ $isActive ? 'rounded-lg bg-[color-mix(in_srgb,var(--theme-accent)_8%,transparent)] px-2 -mx-2' : '' }}"
                    >
                        <div class="min-w-0">
                            <p class="break-all text-sm font-semibold" style="color: var(--theme-header-text-color);">
                                {{ e((string) ($entry['url'] ?? '')) }}
                            </p>
                            <p class="mt-0.5 text-xs" style="color: var(--theme-muted-text-color);">
                                {{ __('Mobile') }} {{ $mobileScore ?? '—' }}
                                · {{ __('Desktop') }} {{ $desktopScore ?? '—' }}
                                @if (! empty($entry['created_at']))
                                    · {{ $entry['created_at'] }}
                                @endif
                            </p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <x-ui.button type="button" variant="outline" size="sm" wire:click="loadRun({{ $historyRunId }})">
                                {{ __('View') }}
                            </x-ui.button>
                            <x-ui.button type="button" variant="ghost" size="sm" wire:click="deleteRun({{ $historyRunId }})" wire:confirm="{{ __('Remove this saved PageSpeed run?') }}">
                                {{ __('Delete') }}
                            </x-ui.button>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.card>
</div>