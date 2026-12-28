@props(['meter' => [], 'class' => ''])

@php
    $showMeter = (bool) ($meter['show_meter'] ?? false);
    $remainingPercent = (int) ($meter['remaining_percent'] ?? 0);
    $barWidth = (int) ($meter['bar_width_percent'] ?? 0);
    $color = (string) ($meter['color'] ?? \Modules\AppCredits\Support\CreditQuotaMeter::COLOR_GREEN);
@endphp

@if ($showMeter)
    <div class="{{ $class }} space-y-2">
        <div class="flex items-center justify-between gap-2 text-[10px] font-bold uppercase tracking-[0.14em]" style="color: var(--theme-muted-text-color);">
            <span>{{ __('Credits left') }}</span>
            <span class="tabular-nums" style="color: {{ $color }};">{{ $remainingPercent }}%</span>
        </div>
        <div class="h-1.5 overflow-hidden rounded-full bg-slate-200/80 dark:bg-slate-800/90">
            <div
                class="h-full rounded-full transition-[width] duration-300"
                style="width: {{ $barWidth }}%; background-color: {{ $color }};"
            ></div>
        </div>
    </div>
@endif