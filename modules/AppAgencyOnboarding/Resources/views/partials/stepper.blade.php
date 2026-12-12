@props([
    'steps' => null,
    'current' => 1,
    'variant' => 'full',
])

@php
    if ($steps === null || $steps === []) {
        $legacySteps = $variant === 'additional'
            ? [
                1 => __('Project'),
                2 => __('Setup'),
            ]
            : [
                1 => __('Plan'),
                2 => __('Project'),
                3 => __('Setup'),
            ];

        $steps = [];
        foreach ($legacySteps as $number => $label) {
            $steps[] = [
                'number' => $number,
                'key' => (string) $number,
                'label' => $label,
                'url' => null,
                'complete' => $number < $current,
                'current' => $number === $current,
                'summary' => null,
            ];
        }
    }
@endphp

<nav class="mb-8 flex flex-wrap items-center justify-center gap-2 sm:gap-3" aria-label="{{ __('Onboarding progress') }}">
    @foreach ($steps as $step)
        @php
            $isCurrent = (bool) ($step['current'] ?? false);
            $isComplete = (bool) ($step['complete'] ?? false) && ! $isCurrent;
            $url = $step['url'] ?? null;
            $canNavigate = filled($url) && ! $isCurrent;
            $summary = trim((string) ($step['summary'] ?? ''));
        @endphp

        @if ($canNavigate)
            <a
                href="{{ $url }}"
                class="flex max-w-[11rem] items-center gap-2 rounded-full px-3 py-2 text-sm font-semibold transition hover:opacity-90 sm:max-w-none sm:px-4"
                style="color: var(--theme-header-text-color); border: 1px solid rgba(var(--theme-border-color-rgb), 0.55); background-color: rgba(var(--theme-surface-base-rgb,255,255,255),0.96);"
                title="{{ __('Go back to :step', ['step' => $step['label']]) }}"
            >
        @else
            <div
                class="flex max-w-[11rem] items-center gap-2 rounded-full px-3 py-2 text-sm font-semibold transition sm:max-w-none sm:px-4"
                @if ($isCurrent)
                    style="background-color: rgba(var(--theme-accent-rgb), 0.12); color: var(--theme-accent); border: 1px solid rgba(var(--theme-accent-rgb), 0.22);"
                @elseif ($isComplete)
                    style="color: var(--theme-header-text-color); border: 1px solid rgba(var(--theme-success-color-rgb, 34, 197, 94), 0.35); background-color: rgba(var(--theme-success-color-rgb, 34, 197, 94), 0.08);"
                @else
                    style="color: var(--theme-muted-text-color); border: 1px solid transparent;"
                @endif
                @if ($isCurrent) aria-current="step" @endif
            >
        @endif
            <span
                class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-bold"
                @if ($isCurrent)
                    style="background-color: var(--theme-accent); color: #fff;"
                @elseif ($isComplete)
                    style="background-color: var(--theme-success-color, #22c55e); color: #fff;"
                @else
                    style="background-color: rgba(var(--theme-border-color-rgb), 0.2); color: var(--theme-muted-text-color);"
                @endif
            >
                @if ($isComplete)
                    <i class="fa-solid fa-check text-[11px]" aria-hidden="true"></i>
                    <span class="sr-only">{{ __('Completed') }}</span>
                @else
                    {{ $step['number'] }}
                @endif
            </span>
            <span class="hidden min-w-0 flex-col text-left sm:flex">
                <span class="truncate leading-tight">{{ $step['label'] }}</span>
                @if ($summary !== '' && ($isComplete || $isCurrent))
                    <span class="truncate text-[11px] font-medium leading-tight opacity-80">{{ $summary }}</span>
                @endif
            </span>
            <span class="sm:hidden">{{ $step['label'] }}</span>
        @if ($canNavigate)
            </a>
        @else
            </div>
        @endif

        @if (! $loop->last)
            <span
                class="hidden h-0.5 w-8 rounded-full sm:block sm:w-12"
                @if ($isComplete || $isCurrent)
                    style="background-color: var(--theme-accent);"
                @else
                    style="background-color: rgba(var(--theme-border-color-rgb), 0.5);"
                @endif
                aria-hidden="true"
            ></span>
        @endif
    @endforeach
</nav>