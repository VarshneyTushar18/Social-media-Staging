<div class="space-y-6 min-w-0">
    @php
        $projectName = $project?->name ?? __('Project');
    @endphp

    <x-ui.sub-header
        :eyebrow="$projectName.' / '.__('SEO')"
        :title="__('PageSpeed Insights')"
        :description="__('Google Lighthouse lab data for performance, accessibility, SEO, and best practices. Free API quota applies.')"
    />

    @unless ($pageSpeedConfigured)
        <x-ui.alert
            variant="warning"
            inline
            :description="__('An administrator must add the Google PageSpeed Insights API key in Admin → AI Settings → SEO integrations before tests can run here.')"
        />
    @endunless

    <x-ui.card class="p-6 sm:p-8 space-y-4">
        <x-ui.input wire:model="auditUrl" :label="__('Website URL')" placeholder="https://example.com" autocomplete="off" />
        @error('auditUrl')
            <p class="text-sm font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
        @enderror
        <x-ui.radio-group
            name="psi_strategy"
            wire:model.live="strategy"
            :label="__('Device')"
            :options="[
                ['value' => 'mobile', 'label' => __('Mobile')],
                ['value' => 'desktop', 'label' => __('Desktop')],
            ]"
            :value="$strategy"
        />
        <x-ui.button type="button" wire:click="runPageSpeedTest" wire:loading.attr="disabled" wire:target="runPageSpeedTest" class="min-w-[12rem]">
            <span wire:loading.remove wire:target="runPageSpeedTest">
                <i class="fa-solid fa-gauge-high mr-2 text-[11px]"></i>
                {{ __('Run PageSpeed test') }}
            </span>
            <span wire:loading.flex wire:target="runPageSpeedTest" class="inline-flex items-center gap-2">
                <x-ui.spinner size="sm" tone="white" />
                {{ __('Please wait…') }}
            </span>
        </x-ui.button>
        <p class="text-xs" style="color: var(--theme-muted-text-color);">
            {{ __('Uses Google PageSpeed Insights API. Results also feed health checks when the same URL is audited.') }}
        </p>
    </x-ui.card>

    @if (is_array($report))
        @php
            $cats = is_array($report['categories'] ?? null) ? $report['categories'] : [];
            $vitals = is_array($report['vitals'] ?? null) ? $report['vitals'] : [];
            $opportunities = is_array($report['opportunities'] ?? null) ? $report['opportunities'] : [];
            $scoreColor = static function (?int $score): string {
                if ($score === null) {
                    return 'text-slate-500';
                }

                return $score >= 90 ? 'text-emerald-600' : ($score >= 50 ? 'text-amber-600' : 'text-rose-600');
            };
        @endphp
        <section
            class="overflow-hidden rounded-[1.35rem] border p-6 sm:p-8 space-y-6"
            style="border-color: rgba(var(--theme-border-color-rgb), 0.65); background-color: color-mix(in srgb, var(--theme-surface-base) 96%, transparent);"
        >
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <p class="text-xs font-medium" style="color: var(--theme-muted-text-color);">
                        {{ __('Google Lighthouse') }} · {{ strtoupper((string) ($report['strategy'] ?? 'mobile')) }}
                        @if (! empty($report['fetched_at']))
                            · {{ __('Tested') }} {{ \Illuminate\Support\Carbon::parse($report['fetched_at'])->format('M d, Y H:i') }}
                        @endif
                    </p>
                    <h2 class="mt-1 break-all text-lg font-semibold" style="color: var(--theme-header-text-color);">
                        {{ $report['url'] ?? $auditUrl }}
                    </h2>
                </div>
                @if (! empty($report['psi_web_url']))
                    <x-ui.button :href="$report['psi_web_url']" target="_blank" variant="outline" size="sm">
                        {{ __('Open in PageSpeed.web.dev') }}
                        <i class="fa-solid fa-arrow-up-right-from-square ml-2 text-[10px]"></i>
                    </x-ui.button>
                @endif
            </div>

            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    'performance' => __('Performance'),
                    'accessibility' => __('Accessibility'),
                    'best-practices' => __('Best practices'),
                    'seo' => __('SEO'),
                ] as $key => $label)
                    @php $val = isset($cats[$key]) ? (int) $cats[$key] : null; @endphp
                    <div class="rounded-xl border px-4 py-4 text-center" style="border-color: rgba(var(--theme-border-color-rgb), 0.55);">
                        <p class="text-[10px] font-bold uppercase tracking-wide" style="color: var(--theme-muted-text-color);">{{ $label }}</p>
                        <p class="mt-2 text-3xl font-bold tabular-nums {{ $scoreColor($val) }}">{{ $val ?? '—' }}</p>
                        <p class="text-[10px]" style="color: var(--theme-muted-text-color);">/ 100</p>
                    </div>
                @endforeach
            </div>

            <div>
                <h3 class="text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ __('Core metrics (lab)') }}</h3>
                <dl class="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ([
                        'fcp' => 'First Contentful Paint',
                        'lcp' => 'Largest Contentful Paint',
                        'tbt' => 'Total Blocking Time',
                        'cls' => 'Cumulative Layout Shift',
                        'speed_index' => 'Speed Index',
                        'tti' => 'Time to Interactive',
                    ] as $key => $label)
                        <div class="rounded-lg border px-3 py-2.5" style="border-color: rgba(var(--theme-border-color-rgb), 0.45);">
                            <dt class="text-[10px] font-semibold uppercase tracking-wide" style="color: var(--theme-muted-text-color);">{{ __($label) }}</dt>
                            <dd class="mt-1 text-sm font-semibold tabular-nums" style="color: var(--theme-header-text-color);">
                                {{ $vitals[$key] ?? '—' }}
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            @if ($opportunities !== [])
                <div>
                    <h3 class="text-sm font-semibold text-amber-700 dark:text-amber-400">{{ __('Top opportunities') }}</h3>
                    <ul class="mt-3 space-y-2">
                        @foreach ($opportunities as $row)
                            <li class="rounded-lg border border-amber-200/60 bg-amber-50/50 px-3 py-2.5 dark:border-amber-900/40 dark:bg-amber-950/25">
                                <p class="text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ $row['title'] ?? '' }}</p>
                                @if (! empty($row['display']))
                                    <p class="mt-0.5 text-xs font-medium text-amber-800 dark:text-amber-300">{{ $row['display'] }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>
    @endif
</div>