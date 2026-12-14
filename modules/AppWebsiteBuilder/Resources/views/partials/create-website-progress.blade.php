@props(['step' => 1, 'buildPath' => ''])

@php
    $isTemplatePath = $buildPath === 'template';
    $isPromptPath = $buildPath === 'ai';

    $steps = [
        1 => __('Method'),
    ];

    if ($isTemplatePath) {
        $steps[2] = __('Type');
        $steps[3] = __('Template');
    } elseif ($isPromptPath) {
        $steps[2] = __('Name');
        $steps[3] = __('Logo');
        $steps[4] = __('Describe');
        $steps[5] = __('Review');
    } else {
        $steps[2] = __('Next');
    }

    $total = count($steps);
    $current = max(1, min($step, $total));
@endphp

<div class="wizard-progress mb-6 w-full">
    <nav
        class="grid w-full gap-x-2 gap-y-3 sm:gap-x-3"
        style="grid-template-columns: repeat({{ $total }}, minmax(0, 1fr));"
        aria-label="{{ __('Create website progress') }}"
    >
        @foreach ($steps as $number => $label)
            @php
                $isCurrent = $number === $current;
                $isComplete = $number < $current;
                $isActiveTrack = $number <= $current;
            @endphp
            <div class="min-w-0">
                <div
                    class="flex items-center justify-center gap-1.5 sm:justify-start sm:gap-2"
                    @if ($isCurrent)
                        style="color: var(--theme-header-text-color);"
                    @elseif ($isComplete)
                        style="color: var(--theme-header-text-color);"
                    @else
                        style="color: var(--theme-muted-text-color);"
                    @endif
                >
                    <span
                        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-[11px] font-bold"
                        @if ($isCurrent || $isComplete)
                            style="background-color: var(--theme-accent); color: #fff;"
                        @else
                            style="background-color: rgba(var(--theme-border-color-rgb), 0.35); color: var(--theme-muted-text-color);"
                        @endif
                        aria-hidden="true"
                    >
                        @if ($isComplete)
                            <i class="fa-solid fa-check text-[10px]"></i>
                        @else
                            {{ $number }}
                        @endif
                    </span>
                    <span @class([
                        'truncate text-[11px] font-semibold sm:text-xs',
                        'font-bold' => $isCurrent,
                    ])>{{ $label }}</span>
                </div>
                <div
                    class="mt-2.5 h-1.5 w-full rounded-full transition-colors duration-300"
                    @if ($isActiveTrack)
                        style="background-color: var(--theme-accent);"
                    @else
                        style="background-color: rgba(var(--theme-border-color-rgb), 0.38);"
                    @endif
                    aria-hidden="true"
                ></div>
            </div>
        @endforeach
    </nav>
</div>