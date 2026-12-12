@php
    $report = is_array($report ?? null) ? $report : [];
    $cats = is_array($report['categories'] ?? null) ? $report['categories'] : [];
    $vitals = is_array($report['vitals'] ?? null) ? $report['vitals'] : [];
    $opportunities = is_array($report['opportunities'] ?? null) ? $report['opportunities'] : [];
    $perfScore = isset($cats['performance']) ? (int) $cats['performance'] : null;
    $ringRadius = 48;
    $ringStroke = 10;
    $ringCircumference = round(2 * pi() * $ringRadius, 2);
    $ringProgress = $perfScore !== null ? max(0, min(100, $perfScore)) / 100 : 0;
    $ringDash = round($ringCircumference * $ringProgress, 2);
    $ringGap = round($ringCircumference - $ringDash, 2);
    $ringColor = $perfScore === null ? '#94a3b8' : ($perfScore >= 90 ? '#22c55e' : ($perfScore >= 50 ? '#f59e0b' : '#ef4444'));
    $verdict = static function (?int $score): string {
        if ($score === null) {
            return __('No data');
        }
        if ($score >= 90) {
            return __('Good');
        }
        if ($score >= 50) {
            return __('Needs improvement');
        }

        return __('Poor');
    };
    $verdictClass = static function (?int $score): string {
        if ($score === null) {
            return 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300';
        }
        if ($score >= 90) {
            return 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300';
        }
        if ($score >= 50) {
            return 'bg-amber-100 text-amber-900 dark:bg-amber-950/40 dark:text-amber-200';
        }

        return 'bg-rose-100 text-rose-800 dark:bg-rose-950/45 dark:text-rose-300';
    };
    $barColor = static function (?int $score): string {
        if ($score === null) {
            return '#94a3b8';
        }

        return $score >= 90 ? '#22c55e' : ($score >= 50 ? '#f59e0b' : '#ef4444');
    };
    $vitalTone = static function (string $key, ?string $display): string {
        if ($display === null || $display === '') {
            return 'muted';
        }
        $n = (float) preg_replace('/[^0-9.]/', '', $display);
        if ($key === 'lcp') {
            return $n <= 2.5 ? 'good' : ($n <= 4.0 ? 'warn' : 'bad');
        }
        if ($key === 'fcp') {
            return $n <= 1.8 ? 'good' : ($n <= 3.0 ? 'warn' : 'bad');
        }
        if ($key === 'cls') {
            return $n <= 0.1 ? 'good' : ($n <= 0.25 ? 'warn' : 'bad');
        }
        if ($key === 'tbt') {
            return $n <= 200 ? 'good' : ($n <= 600 ? 'warn' : 'bad');
        }

        return 'muted';
    };
    $vitalClasses = [
        'good' => 'border-emerald-500/40 bg-emerald-50/80 dark:bg-emerald-950/30 text-emerald-800 dark:text-emerald-200',
        'warn' => 'border-amber-500/40 bg-amber-50/80 dark:bg-amber-950/30 text-amber-900 dark:text-amber-200',
        'bad' => 'border-rose-500/40 bg-rose-50/80 dark:bg-rose-950/30 text-rose-800 dark:text-rose-200',
        'muted' => '',
    ];
    $categoryMeta = [
        'performance' => ['label' => __('Performance'), 'icon' => 'fa-gauge-high', 'hint' => __('Speed and load experience')],
        'accessibility' => ['label' => __('Accessibility'), 'icon' => 'fa-universal-access', 'hint' => __('Inclusive for all users')],
        'best-practices' => ['label' => __('Best practices'), 'icon' => 'fa-shield-halved', 'hint' => __('Security & modern standards')],
        'seo' => ['label' => __('SEO'), 'icon' => 'fa-magnifying-glass-chart', 'hint' => __('Search-friendly basics')],
    ];
@endphp

<section
    id="pagespeed-report"
    class="overflow-hidden rounded-[1.75rem] border shadow-[0_30px_80px_-50px_rgba(15,23,42,0.35)]"
    style="border-color: rgba(var(--theme-border-color-rgb), 0.65); background-color: color-mix(in srgb, var(--theme-surface-base) 97%, transparent);"
>
    <div class="border-b px-5 py-4 sm:px-8 sm:py-5" style="border-color: rgba(var(--theme-border-color-rgb), 0.45);">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide" style="background: rgba(var(--theme-accent-rgb), 0.12); color: var(--theme-accent);">
                        {{ __('Google Lighthouse') }}
                    </span>
                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide {{ $verdictClass($perfScore) }}">
                        {{ $verdict($perfScore) }}
                    </span>
                    <span class="text-[10px] font-semibold uppercase tracking-wide" style="color: var(--theme-muted-text-color);">
                        {{ strtoupper((string) ($report['strategy'] ?? 'mobile')) }} · {{ __('Lab simulation') }}
                    </span>
                </div>
                <h2 class="mt-3 break-all text-xl font-semibold tracking-tight sm:text-2xl" style="color: var(--theme-header-text-color);">
                    {{ $report['url'] ?? '' }}
                </h2>
                <p class="mt-2 max-w-2xl text-sm leading-relaxed" style="color: var(--theme-muted-text-color);">
                    {{ __('The ring below is a Lighthouse lab simulation and can change a few points between runs. Chrome field data (if shown) is the more stable real-user picture.') }}
                    @if (! empty($report['fetched_at']))
                        <span class="block mt-1 text-xs">{{ __('Tested') }} {{ \Illuminate\Support\Carbon::parse($report['fetched_at'])->format('M d, Y H:i') }}</span>
                    @endif
                </p>
            </div>
            <div class="flex shrink-0 flex-wrap gap-2">
                @if (! empty($report['psi_web_url']))
                    <x-ui.button :href="$report['psi_web_url']" target="_blank" variant="outline" size="sm">
                        <i class="fa-solid fa-arrow-up-right-from-square mr-2 text-[10px]"></i>
                        {{ __('Verify on PageSpeed') }}
                    </x-ui.button>
                @endif
            </div>
        </div>
    </div>

    @php
        $crux = is_array($report['crux'] ?? null) ? $report['crux'] : null;
        $cruxOverall = strtoupper((string) ($crux['overall'] ?? ''));
        $cruxTone = match ($cruxOverall) {
            'FAST' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300',
            'AVERAGE' => 'bg-amber-100 text-amber-900 dark:bg-amber-950/40 dark:text-amber-200',
            'SLOW' => 'bg-rose-100 text-rose-800 dark:bg-rose-950/45 dark:text-rose-300',
            default => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
        };
        $cruxMetricClass = static function (?array $metric): string {
            $cat = strtoupper((string) ($metric['category'] ?? ''));

            return match ($cat) {
                'FAST' => 'border-emerald-500/40 bg-emerald-50/80 dark:bg-emerald-950/30 text-emerald-800 dark:text-emerald-200',
                'AVERAGE' => 'border-amber-500/40 bg-amber-50/80 dark:bg-amber-950/30 text-amber-900 dark:text-amber-200',
                'SLOW' => 'border-rose-500/40 bg-rose-50/80 dark:bg-rose-950/30 text-rose-800 dark:text-rose-200',
                default => '',
            };
        };
    @endphp

    @if ($crux !== null)
        <div class="border-b p-5 sm:p-8" style="border-color: rgba(var(--theme-border-color-rgb), 0.45);">
            <div class="flex flex-wrap items-center gap-2">
                <h3 class="text-base font-semibold" style="color: var(--theme-header-text-color);">{{ __('Real-user experience (Chrome)') }}</h3>
                @if ($cruxOverall !== '')
                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide {{ $cruxTone }}">
                        {{ $cruxOverall === 'FAST' ? __('Good') : ($cruxOverall === 'AVERAGE' ? __('Needs improvement') : __('Poor')) }}
                    </span>
                @endif
            </div>
            <p class="mt-1 text-sm" style="color: var(--theme-muted-text-color);">
                {{ ($crux['source'] ?? '') === 'origin'
                    ? __('28-day Chrome data for this origin (this exact URL did not have enough samples).')
                    : __('28-day Chrome data for this URL. This is closer to what Google uses than a single lab score.') }}
            </p>
            <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                @foreach ([
                    'lcp' => __('LCP'),
                    'inp' => __('INP'),
                    'cls' => __('CLS'),
                    'fcp' => __('FCP'),
                    'ttfb' => __('TTFB'),
                ] as $key => $label)
                    @php $metric = is_array($crux[$key] ?? null) ? $crux[$key] : null; @endphp
                    <div class="rounded-xl border px-4 py-3 {{ $cruxMetricClass($metric) }}" @if($metric === null) style="border-color: rgba(var(--theme-border-color-rgb), 0.45);" @endif>
                        <p class="text-[10px] font-bold uppercase tracking-wide opacity-80">{{ $label }}</p>
                        <p class="mt-2 text-lg font-bold tabular-nums">{{ $metric['value'] ?? '—' }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="grid gap-8 border-b p-5 sm:p-8 lg:grid-cols-[minmax(220px,280px)_1fr] lg:gap-10" style="border-color: rgba(var(--theme-border-color-rgb), 0.45);">
        <div class="flex flex-col items-center justify-center text-center">
            <div class="relative h-[168px] w-[168px] overflow-visible">
                <svg class="h-full w-full -rotate-90 overflow-visible" viewBox="0 0 120 120" aria-hidden="true">
                    <circle
                        cx="60" cy="60" r="{{ $ringRadius }}"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="{{ $ringStroke }}"
                        class="opacity-25"
                        style="color: var(--theme-border-color);"
                    />
                    <circle
                        cx="60" cy="60" r="{{ $ringRadius }}"
                        fill="none"
                        stroke="{{ $ringColor }}"
                        stroke-width="{{ $ringStroke }}"
                        stroke-linecap="round"
                        stroke-dasharray="{{ $ringDash }} {{ $ringGap }}"
                    />
                </svg>
                <div class="absolute inset-0 flex flex-col items-center justify-center px-2">
                    <span class="text-4xl font-bold tabular-nums leading-none" style="color: var(--theme-header-text-color);">{{ $perfScore ?? '—' }}</span>
                    <span class="mt-1 text-[10px] font-bold uppercase tracking-wider" style="color: var(--theme-muted-text-color);">{{ __('Performance') }}</span>
                </div>
            </div>
            <p class="mt-4 text-sm font-medium" style="color: var(--theme-header-text-color);">{{ __('Primary speed score') }}</p>
            <p class="mt-1 text-xs" style="color: var(--theme-muted-text-color);">{{ $verdict($perfScore) }}</p>
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
            @foreach ($categoryMeta as $key => $meta)
                @php
                    $val = isset($cats[$key]) ? (int) $cats[$key] : null;
                    $width = $val !== null ? max(4, $val) : 0;
                @endphp
                <div
                    class="rounded-xl border p-4"
                    style="border-color: rgba(var(--theme-border-color-rgb), 0.5); background: color-mix(in srgb, var(--theme-surface-base) 99%, transparent);"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg" style="background: rgba(var(--theme-accent-rgb), 0.1); color: var(--theme-accent);">
                                <i class="fa-solid {{ $meta['icon'] }} text-sm"></i>
                            </span>
                            <div>
                                <p class="text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ $meta['label'] }}</p>
                                <p class="text-[11px]" style="color: var(--theme-muted-text-color);">{{ $meta['hint'] }}</p>
                            </div>
                        </div>
                        <span class="text-2xl font-bold tabular-nums" style="color: {{ $barColor($val) }};">{{ $val ?? '—' }}</span>
                    </div>
                    <div class="mt-3 h-2 overflow-hidden rounded-full" style="background: rgba(var(--theme-border-color-rgb), 0.3);">
                        <div class="h-full rounded-full transition-all" style="width: {{ $width }}%; background-color: {{ $barColor($val) }};"></div>
                    </div>
                    <p class="mt-2 text-[11px] font-medium" style="color: var(--theme-muted-text-color);">{{ $verdict($val) }}</p>
                </div>
            @endforeach
        </div>
    </div>

    <div class="border-b p-5 sm:p-8" style="border-color: rgba(var(--theme-border-color-rgb), 0.45);">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h3 class="text-base font-semibold" style="color: var(--theme-header-text-color);">{{ __('Core Web Vitals (lab)') }}</h3>
                <p class="mt-1 text-sm" style="color: var(--theme-muted-text-color);">
                    {{ __('Green = within common targets. These are simulated metrics, not CrUX field data.') }}
                </p>
            </div>
        </div>
        <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ([
                'lcp' => ['label' => __('Largest Contentful Paint'), 'target' => '≤ 2.5 s'],
                'fcp' => ['label' => __('First Contentful Paint'), 'target' => '≤ 1.8 s'],
                'cls' => ['label' => __('Cumulative Layout Shift'), 'target' => '≤ 0.1'],
                'tbt' => ['label' => __('Total Blocking Time'), 'target' => '≤ 200 ms'],
                'speed_index' => ['label' => __('Speed Index'), 'target' => ''],
                'tti' => ['label' => __('Time to Interactive'), 'target' => ''],
            ] as $key => $meta)
                @php
                    $display = $vitals[$key] ?? null;
                    $tone = $vitalTone($key, $display);
                    $toneClass = $vitalClasses[$tone] ?? $vitalClasses['muted'];
                @endphp
                <div class="rounded-xl border px-4 py-3.5 {{ $toneClass }}" @if($tone === 'muted') style="border-color: rgba(var(--theme-border-color-rgb), 0.45);" @endif>
                    <p class="text-[10px] font-bold uppercase tracking-wide opacity-80">{{ $meta['label'] }}</p>
                    <p class="mt-2 text-xl font-bold tabular-nums">{{ $display ?? '—' }}</p>
                    @if ($meta['target'] !== '')
                        <p class="mt-1 text-[11px] opacity-75">{{ __('Target') }}: {{ $meta['target'] }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    @if ($opportunities !== [])
        <div class="p-5 sm:p-8">
            <h3 class="text-base font-semibold" style="color: var(--theme-header-text-color);">
                <i class="fa-solid fa-bolt mr-2 text-amber-500"></i>
                {{ __('Fastest wins') }}
            </h3>
            <p class="mt-1 text-sm" style="color: var(--theme-muted-text-color);">{{ __('Lighthouse opportunities ordered by impact — share this list with your developer or agency.') }}</p>
            <ul class="mt-4 space-y-3">
                @foreach ($opportunities as $index => $row)
                    <li
                        class="flex gap-4 rounded-xl border border-amber-200/70 bg-gradient-to-r from-amber-50/90 to-transparent px-4 py-3.5 dark:border-amber-900/45 dark:from-amber-950/35"
                    >
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-amber-500/15 text-sm font-bold text-amber-700 dark:text-amber-300">{{ $index + 1 }}</span>
                        <div class="min-w-0">
                            <p class="text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ $row['title'] ?? '' }}</p>
                            @if (! empty($row['display']))
                                <p class="mt-1 inline-flex rounded-md bg-amber-500/10 px-2 py-0.5 text-xs font-semibold text-amber-800 dark:text-amber-200">
                                    {{ __('Potential savings') }}: {{ $row['display'] }}
                                </p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    @else
        <div class="px-5 py-6 text-center sm:px-8" style="color: var(--theme-muted-text-color);">
            <p class="text-sm">{{ __('No major Lighthouse opportunities were surfaced for this run.') }}</p>
        </div>
    @endif
</section>