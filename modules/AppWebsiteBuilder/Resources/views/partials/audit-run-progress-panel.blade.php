@props([
    'wireTarget' => 'runSeoAudit',
])

@php
    $loadingSteps = [
        __('Please wait while we run your health check…'),
        __('Fetching the page securely…'),
        __('Scanning links, images, HTTPS, and accessibility…'),
        __('Measuring speed and mobile signals…'),
        __('Generating AI summary and fix recommendations…'),
    ];
@endphp

<div
    wire:loading.flex
    wire:target="{{ $wireTarget }}"
    {{ $attributes->class('mt-4 flex-col gap-4 overflow-hidden rounded-[1.35rem] border px-5 py-5 sm:px-6') }}
    style="border-color: rgba(var(--theme-accent-rgb), 0.22); background: linear-gradient(135deg, color-mix(in srgb, var(--theme-surface-base) 92%, var(--theme-accent) 8%), color-mix(in srgb, var(--theme-surface-base) 98%, transparent)); box-shadow: 0 24px 60px -40px rgba(var(--theme-accent-rgb), 0.45);"
    role="status"
    aria-live="polite"
    aria-busy="true"
    x-data="{
        progress: 6,
        stepIndex: 0,
        timer: null,
        steps: @js($loadingSteps),
        start() {
            this.progress = 6;
            this.stepIndex = 0;
            if (this.timer) {
                clearInterval(this.timer);
            }
            this.timer = setInterval(() => {
                const cap = 94;
                const remaining = cap - this.progress;
                const bump = Math.max(1, Math.round(remaining * 0.11));
                this.progress = Math.min(cap, this.progress + bump);
                const slot = 100 / this.steps.length;
                this.stepIndex = Math.min(this.steps.length - 1, Math.floor(this.progress / slot));
            }, 850);
        },
    }"
    x-init="start(); $cleanup(() => { if (timer) clearInterval(timer); })"
>
    <div class="flex items-start gap-4">
        <div class="relative flex h-12 w-12 shrink-0 items-center justify-center">
            <span
                class="absolute inset-0 rounded-full opacity-40 animate-ping"
                style="background-color: rgba(var(--theme-accent-rgb), 0.25);"
            ></span>
            <span
                class="relative inline-flex h-12 w-12 items-center justify-center rounded-full"
                style="background-color: rgba(var(--theme-accent-rgb), 0.14); color: var(--theme-accent);"
            >
                <i class="fa-solid fa-heart-pulse text-lg animate-pulse"></i>
            </span>
        </div>
        <div class="min-w-0 flex-1 pt-0.5">
            <p class="text-sm font-semibold tracking-tight" style="color: var(--theme-header-text-color);">
                {{ __('Running health check') }}
            </p>
            <p class="mt-1 text-sm leading-relaxed" style="color: var(--theme-muted-text-color);" x-text="steps[stepIndex]"></p>
            <p class="mt-2 text-[11px] font-medium uppercase tracking-wide" style="color: var(--theme-muted-text-color);">
                {{ __('This usually takes 15–45 seconds. Do not close this tab.') }}
            </p>
        </div>
        <div class="hidden shrink-0 tabular-nums text-lg font-bold sm:block" style="color: var(--theme-accent);">
            <span x-text="progress"></span>%
        </div>
    </div>

    <div class="space-y-2">
        <div class="h-2.5 overflow-hidden rounded-full" style="background: rgba(var(--theme-border-color-rgb), 0.35);">
            <div
                class="h-full rounded-full transition-[width] duration-700 ease-out"
                style="background: linear-gradient(90deg, var(--theme-accent), color-mix(in srgb, var(--theme-accent) 65%, #22c55e)); width: 0%;"
                x-bind:style="'width: ' + progress + '%'"
            ></div>
        </div>
        <div class="flex items-center justify-between gap-2 text-[11px] font-medium sm:hidden" style="color: var(--theme-muted-text-color);">
            <span>{{ __('Progress') }}</span>
            <span class="tabular-nums" style="color: var(--theme-accent);"><span x-text="progress"></span>%</span>
        </div>
    </div>

    <ul class="grid gap-2 text-xs sm:grid-cols-2" style="color: var(--theme-muted-text-color);">
        @foreach (array_slice($loadingSteps, 1) as $index => $label)
            @php($stepKey = $index + 1)
            <li
                class="flex items-center gap-2 rounded-lg px-2 py-1.5 transition-colors"
                x-bind:class="stepIndex > {{ $stepKey }} ? 'font-medium' : ''"
                x-bind:style="stepIndex > {{ $stepKey }} ? 'color: var(--theme-header-text-color); background: rgba(var(--theme-accent-rgb), 0.08);' : (stepIndex === {{ $stepKey }} ? 'color: var(--theme-header-text-color);' : '')"
            >
                <i
                    class="fa-solid text-[10px]"
                    x-bind:class="stepIndex > {{ $stepKey }} ? 'fa-circle-check text-emerald-500' : (stepIndex === {{ $stepKey }} ? 'fa-spinner animate-spin' : 'fa-circle text-[8px] opacity-40')"
                ></i>
                <span class="leading-snug">{{ $label }}</span>
            </li>
        @endforeach
    </ul>
</div>