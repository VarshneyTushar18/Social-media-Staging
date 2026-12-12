@php
    $auditResult = is_array($auditResult ?? null) ? $auditResult : [];
    $auditScore = max(0, min(100, (int) ($auditResult['score'] ?? 0)));
    $auditFixes = is_array($auditResult['fixes'] ?? null) ? $auditResult['fixes'] : [];
    $auditStrengths = is_array($auditResult['strengths'] ?? null) ? $auditResult['strengths'] : [];
    $auditMetrics = is_array($auditResult['metrics'] ?? null) ? $auditResult['metrics'] : [];
    $failedCount = count($auditFixes);
    $passedCount = count($auditStrengths);
    $warningsCount = 0;
    $statTotal = max(1, $failedCount + $warningsCount + $passedCount);
    $ringRadius = 54;
    $ringCircumference = round(2 * pi() * $ringRadius, 2);
    $ringOffset = round($ringCircumference * (1 - $auditScore / 100), 2);
    $ringColor = $auditScore >= 75 ? '#22c55e' : ($auditScore >= 50 ? '#f59e0b' : '#ef4444');
    $sectionId = $sectionId ?? 'audit-report';
    $showClose = (bool) ($showClose ?? false);
    $closeAction = $closeAction ?? 'clearAuditReport';
    $generatedAt = $generatedAt ?? now()->format('M d, Y H:i');
    $reviewLabel = ! empty($auditResult['used_ai']) ? __('AI review') : __('Checklist review');
    $metricLabels = [
        'https_ssl' => __('HTTPS & SSL'),
        'performance' => __('Performance'),
        'mobile_responsiveness' => __('Mobile'),
        'broken_links' => __('Links'),
        'image_loading' => __('Images'),
        'accessibility' => __('Accessibility'),
        'page_loading_speed' => __('Load speed'),
        'design_layout' => __('Layout'),
        'forms_buttons' => __('Forms'),
        'technical_errors' => __('Technical'),
    ];
    $severityLabel = static function (?string $area): string {
        $needle = strtolower((string) $area);
        if ($needle === '' || str_contains($needle, 'general')) {
            return __('MEDIUM');
        }
        if (
            str_contains($needle, 'publish')
            || str_contains($needle, 'trust')
            || str_contains($needle, 'seo')
            || str_contains($needle, 'https')
            || str_contains($needle, 'broken')
            || str_contains($needle, 'accessibility')
        ) {
            return __('HIGH');
        }

        return __('MEDIUM');
    };
    $severityClasses = static function (?string $area): string {
        $needle = strtolower((string) $area);
        $isHigh = ! ($needle === '' || str_contains($needle, 'general'))
            && (
                str_contains($needle, 'publish')
                || str_contains($needle, 'trust')
                || str_contains($needle, 'seo')
                || str_contains($needle, 'https')
                || str_contains($needle, 'broken')
                || str_contains($needle, 'accessibility')
            );

        return $isHigh
            ? 'bg-rose-100 text-rose-700 dark:bg-rose-950/50 dark:text-rose-300'
            : 'bg-amber-100 text-amber-800 dark:bg-amber-950/40 dark:text-amber-200';
    };
    $metricChipClass = static function (mixed $status): string {
        $status = strtolower((string) $status);

        return match ($status) {
            'passed', 'ok', 'good' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-950/40 dark:text-emerald-300',
            'needs_improvement', 'warn', 'warning' => 'bg-amber-50 text-amber-800 ring-amber-600/20 dark:bg-amber-950/40 dark:text-amber-200',
            'failed', 'fail', 'error' => 'bg-rose-50 text-rose-700 ring-rose-600/20 dark:bg-rose-950/40 dark:text-rose-300',
            default => 'bg-slate-50 text-slate-600 ring-slate-500/15 dark:bg-slate-900/50 dark:text-slate-400',
        };
    };
    $metricStatusLabel = static function (mixed $status): string {
        $status = strtolower((string) $status);

        return match ($status) {
            'passed', 'ok', 'good' => __('Pass'),
            'needs_improvement', 'warn', 'warning' => __('Warn'),
            'failed', 'fail', 'error' => __('Fail'),
            default => __('N/A'),
        };
    };
    $displayMetrics = collect($metricLabels)
        ->mapWithKeys(fn ($label, $key) => [$key => $auditMetrics[$key] ?? null])
        ->filter(fn ($value) => filled($value) && ! is_array($value))
        ->all();
@endphp

<section
    id="{{ $sectionId }}"
    class="overflow-hidden rounded-[1.9rem] border shadow-[0_30px_80px_-50px_rgba(15,23,42,0.28)]"
    style="border-color: rgba(var(--theme-border-color-rgb), 0.68); background-color: color-mix(in srgb, var(--theme-surface-base) 96%, transparent);"
>
    <div
        class="flex flex-col gap-3 border-b px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6"
        style="border-color: rgba(var(--theme-border-color-rgb), 0.45);"
    >
        <div class="min-w-0">
            <p class="text-xs font-medium" style="color: var(--theme-muted-text-color);">
                {{ $reviewLabel }}
                · {{ __('Generated') }} {{ $generatedAt }}
                @if (! empty($auditResult['from_public_cache']))
                    · {{ __('Public cache') }}
                @endif
            </p>
            <h2 class="mt-1 break-all text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--theme-header-text-color);">
                {{ $auditResult['target_label'] ?? '' }}
            </h2>
            <p class="mt-0.5 text-xs" style="color: var(--theme-muted-text-color);">
                {{ __('Site quality score (from automated checks — stable for the same page snapshot)') }}
            </p>
        </div>
        <div class="flex shrink-0 items-center gap-2 self-start sm:self-center">
            @if (! empty($auditRunId))
                <x-ui.button
                    :href="route('portal.agents.website.audit.download', $auditRunId)"
                    variant="outline"
                    size="sm"
                >
                    <i class="fa-solid fa-download mr-2 text-[11px]"></i>
                    {{ __('Download PDF') }}
                </x-ui.button>
            @endif
            @if ($showClose)
                <button
                    type="button"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-[0.85rem] border transition hover:bg-[color-mix(in_srgb,var(--theme-surface-soft)_100%,transparent)]"
                    style="border-color: rgba(var(--theme-border-color-rgb), 0.65); color: var(--theme-muted-text-color);"
                    wire:click="{{ $closeAction }}"
                    title="{{ __('Close report') }}"
                    aria-label="{{ __('Close report') }}"
                >
                    <i class="fa-solid fa-xmark text-base"></i>
                </button>
            @endif
        </div>
    </div>

    <div class="grid gap-6 border-b p-5 sm:p-6 lg:grid-cols-[minmax(200px,240px)_1fr] lg:gap-8" style="border-color: rgba(var(--theme-border-color-rgb), 0.45);">
        <div class="flex flex-col items-center justify-center text-center">
            <div class="relative h-[140px] w-[140px]">
                <svg class="h-full w-full -rotate-90" viewBox="0 0 120 120" aria-hidden="true">
                    <circle
                        cx="60"
                        cy="60"
                        r="{{ $ringRadius }}"
                        fill="none"
                        stroke="rgba(var(--theme-border-color-rgb), 0.35)"
                        stroke-width="10"
                    />
                    <circle
                        cx="60"
                        cy="60"
                        r="{{ $ringRadius }}"
                        fill="none"
                        stroke="{{ $ringColor }}"
                        stroke-width="10"
                        stroke-linecap="round"
                        stroke-dasharray="{{ $ringCircumference }}"
                        stroke-dashoffset="{{ $ringOffset }}"
                    />
                </svg>
                <div class="absolute inset-0 flex flex-col items-center justify-center">
                    <span class="text-3xl font-bold tabular-nums leading-none" style="color: var(--theme-header-text-color);">{{ $auditScore }}</span>
                    <span class="mt-1 text-[10px] font-bold uppercase tracking-wider" style="color: var(--theme-muted-text-color);">/ 100</span>
                </div>
            </div>
                    <p class="mt-3 text-[11px] font-semibold uppercase tracking-wide" style="color: var(--theme-muted-text-color);">{{ __('Technical score') }}</p>
        </div>

        <div class="flex min-w-0 flex-col justify-center gap-3">
            @if (filled($auditResult['summary'] ?? null))
                <p class="text-sm leading-snug" style="color: var(--theme-header-text-color);">{{ $auditResult['summary'] }}</p>
            @endif

            <div class="max-w-md space-y-1.5" role="list">
                @if ($failedCount > 0)
                    <div class="flex items-center gap-2">
                        <span class="w-[4.25rem] shrink-0 text-xs font-semibold tabular-nums text-rose-600 dark:text-rose-400">
                            {{ $failedCount }} {{ __('Failed') }}
                        </span>
                        <div class="h-1.5 min-w-0 flex-1 overflow-hidden rounded-full" style="background: rgba(var(--theme-border-color-rgb), 0.25);">
                            <div
                                class="h-full rounded-full bg-rose-500"
                                style="width: {{ max(4, round(($failedCount / $statTotal) * 100)) }}%;"
                            ></div>
                        </div>
                    </div>
                @endif
                @if ($passedCount > 0)
                    <div class="flex items-center gap-2">
                        <span class="w-[4.25rem] shrink-0 text-xs font-semibold tabular-nums text-emerald-600 dark:text-emerald-400">
                            {{ $passedCount }} {{ __('Pass') }}
                        </span>
                        <div class="h-1.5 min-w-0 flex-1 overflow-hidden rounded-full" style="background: rgba(var(--theme-border-color-rgb), 0.25);">
                            <div
                                class="h-full rounded-full bg-emerald-500"
                                style="width: {{ max(4, round(($passedCount / $statTotal) * 100)) }}%;"
                            ></div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    @if ($displayMetrics !== [])
        <details class="group border-b px-5 py-3 sm:px-6" style="border-color: rgba(var(--theme-border-color-rgb), 0.45);">
            <summary class="cursor-pointer list-none text-sm font-semibold marker:content-none" style="color: var(--theme-header-text-color);">
                <span class="inline-flex items-center gap-2">
                    <i class="fa-solid fa-chevron-right text-[10px] transition group-open:rotate-90"></i>
                    {{ __('Automated checks') }}
                </span>
            </summary>
            <div class="mb-2 mt-3 flex flex-wrap gap-2">
                @foreach ($displayMetrics as $key => $status)
                    <span
                        wire:key="metric-{{ $key }}"
                        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $metricChipClass($status) }}"
                    >
                        <span class="opacity-80">{{ $metricLabels[$key] ?? $key }}</span>
                        <span class="tabular-nums">{{ $metricStatusLabel($status) }}</span>
                    </span>
                @endforeach
            </div>
        </details>
    @endif

    @if ($passedCount > 0)
        <details class="group border-b px-5 py-3 sm:px-6" style="border-color: rgba(var(--theme-border-color-rgb), 0.45);">
            <summary class="cursor-pointer list-none text-sm font-semibold text-emerald-700 marker:content-none dark:text-emerald-400">
                <span class="inline-flex items-center gap-2">
                    <i class="fa-solid fa-chevron-right text-[10px] transition group-open:rotate-90"></i>
                    {{ __('What’s working') }} ({{ $passedCount }})
                </span>
            </summary>
            <ul class="mb-2 mt-3 space-y-1.5 text-sm" style="color: var(--theme-header-text-color);">
                @foreach ($auditStrengths as $line)
                    <li wire:key="strength-{{ md5((string) $line) }}" class="flex gap-2">
                        <i class="fa-solid fa-circle-check mt-0.5 shrink-0 text-emerald-600"></i>
                        <span>{{ $line }}</span>
                    </li>
                @endforeach
            </ul>
        </details>
    @endif

    @if ($failedCount > 0)
        <div class="p-5 sm:p-6">
            <h3 class="flex items-center gap-2 text-base font-semibold text-rose-700 dark:text-rose-400">
                <i class="fa-solid fa-triangle-exclamation text-sm"></i>
                {{ __('Issues to fix') }}
                <span class="text-sm font-normal tabular-nums" style="color: var(--theme-muted-text-color);">({{ $failedCount }})</span>
            </h3>
            <ul
                class="mt-4 max-h-[32rem] space-y-3 overflow-y-auto"
                role="list"
            >
                @foreach ($auditFixes as $index => $fix)
                    @php
                        $area = (string) ($fix['area'] ?? __('General'));
                        $issue = (string) ($fix['issue'] ?? '');
                        $recommendation = (string) ($fix['recommendation'] ?? '');
                    @endphp
                    <li
                        wire:key="fix-{{ $index }}-{{ md5($area.$issue) }}"
                        class="overflow-hidden rounded-xl border border-rose-200/70 dark:border-rose-900/50"
                        style="background: color-mix(in srgb, var(--theme-surface-base) 98%, transparent);"
                    >
                        <div class="border-l-4 border-rose-500 px-4 py-3.5 sm:px-5">
                            <div class="flex flex-wrap items-start gap-2 gap-y-1">
                                <span class="inline-flex shrink-0 rounded px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide {{ $severityClasses($area) }}">
                                    {{ $severityLabel($area) }}
                                </span>
                                <span class="text-[10px] font-bold uppercase tracking-wide text-rose-600/80 dark:text-rose-400/90">{{ $area }}</span>
                            </div>
                            <p class="mt-2 flex gap-2 text-sm font-semibold leading-snug text-rose-700 dark:text-rose-300">
                                <i class="fa-solid fa-circle-xmark mt-0.5 shrink-0 text-rose-500"></i>
                                <span>{{ $issue }}</span>
                            </p>
                            @if ($recommendation !== '')
                                <div class="mt-3 rounded-lg border border-emerald-200/70 bg-emerald-50/90 px-3 py-2.5 dark:border-emerald-900/45 dark:bg-emerald-950/35">
                                    <p class="flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wide text-emerald-800 dark:text-emerald-400">
                                        <i class="fa-solid fa-wrench text-[9px]"></i>
                                        {{ __('Suggested fix') }}
                                    </p>
                                    <p class="mt-1.5 text-sm leading-relaxed text-emerald-950 dark:text-emerald-100">
                                        {{ $recommendation }}
                                    </p>
                                </div>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    @elseif ($passedCount > 0)
        <div class="border-t px-5 py-6 text-center sm:px-6" style="border-color: rgba(var(--theme-border-color-rgb), 0.45);">
            <p class="text-sm font-medium text-emerald-700 dark:text-emerald-400">
                <i class="fa-solid fa-circle-check mr-1"></i>
                {{ __('No critical issues reported — keep monitoring after changes.') }}
            </p>
        </div>
    @endif
</section>