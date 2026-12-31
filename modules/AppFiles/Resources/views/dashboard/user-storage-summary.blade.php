@php
    $storageBytes = (int) ($metrics['storage_bytes'] ?? 0);
    $limitMb = (int) ($metrics['limit_mb'] ?? 0);
    $limitBytes = $limitMb > 0 ? $limitMb * 1024 * 1024 : 0;
    $usagePercentExact = $limitBytes > 0 ? ($storageBytes / $limitBytes) * 100 : null;
    $usagePercentBar = $usagePercentExact !== null ? min(100, max(0, $usagePercentExact)) : 0;

    $formatBytes = static function (int $bytes): string {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2).' GB';
        }

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2).' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 2).' KB';
        }

        return $bytes.' B';
    };

    $limitDisplayMb = $limitMb > 0 ? number_format($limitMb) : null;
    $storageLabel = $formatBytes($storageBytes);
    $averageFileLabel = $formatBytes((int) ($metrics['average_file_bytes'] ?? 0));

    $usageCaption = match (true) {
        $limitMb <= 0 => __('No storage limit on this workspace.'),
        $usagePercentExact === null => __(':used of :limit MB', ['used' => $storageLabel, 'limit' => $limitDisplayMb]),
        $usagePercentExact > 0 && $usagePercentExact < 1 => __('Less than 1% of :limit MB used', ['limit' => $limitDisplayMb]),
        default => __(':percent% of :limit MB used', [
            'percent' => number_format($usagePercentExact, $usagePercentExact >= 10 ? 0 : 1),
            'limit' => $limitDisplayMb,
        ]),
    };

    $categoryLabels = [
        'video' => __('Videos'),
        'image' => __('Images'),
    ];
    $categoryColors = [
        'video' => 'rgba(94, 234, 212, 0.95)',
        'image' => 'rgba(165, 180, 252, 0.95)',
    ];
    $breakdownKeys = ['video', 'image'];
    $breakdownTotal = collect($breakdownKeys)->sum(fn (string $key) => (int) (($storageByCategory[$key] ?? 0)));
@endphp

<section
    class="flex h-full min-h-0 flex-col overflow-hidden rounded-[1.55rem] border px-5 py-6 sm:px-7 sm:py-7"
    style="border-color: rgba(var(--theme-border-color-rgb), 0.55); background: var(--theme-card-background); box-shadow: 0 22px 50px -44px rgba(15, 23, 42, 0.16);"
>
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <h2 class="text-lg font-semibold tracking-[-0.03em]" style="color: var(--theme-header-text-color);">{{ __('Files and storage') }}</h2>
            <p class="mt-1 text-sm" style="color: var(--theme-muted-text-color);">{{ __('Storage usage and asset mix.') }}</p>
        </div>
        <x-ui.button :href="$item['route'] ?? route('portal.files.index')" size="sm" wire:navigate>
            {{ __('Open files') }}
        </x-ui.button>
    </div>

    <div class="mt-6 grid gap-4 lg:grid-cols-2">
        <div
            class="flex min-h-[12rem] flex-col justify-between rounded-[1.2rem] border px-5 py-5 sm:px-6"
            style="border-color: rgba(var(--theme-border-color-rgb), 0.48); background: color-mix(in srgb, var(--theme-surface-overlay) 92%, transparent);"
        >
            <p class="text-sm font-medium" style="color: var(--theme-muted-text-color);">{{ __('Storage usage') }}</p>
            <p class="mt-3 text-[2rem] font-semibold tracking-[-0.04em] sm:text-[2.15rem]" style="color: var(--theme-header-text-color);">{{ $storageLabel }}</p>
            <div class="mt-5 h-2 overflow-hidden rounded-full" style="background: rgba(var(--theme-border-color-rgb), 0.32);">
                <div
                    class="h-full rounded-full"
                    style="width: {{ $usagePercentBar }}%; background: linear-gradient(90deg, rgba(var(--theme-accent-rgb), 0.85), rgba(165, 180, 252, 0.9));"
                ></div>
            </div>
            <p class="mt-3 text-xs leading-5" style="color: var(--theme-muted-text-color);">{{ $usageCaption }}</p>
        </div>

        <div
            class="flex min-h-[12rem] flex-col rounded-[1.2rem] border px-5 py-5 sm:px-6"
            style="border-color: rgba(var(--theme-border-color-rgb), 0.48); background: color-mix(in srgb, var(--theme-surface-overlay) 92%, transparent);"
        >
            <p class="text-sm font-medium" style="color: var(--theme-muted-text-color);">{{ __('Asset mix') }}</p>
            <div class="mt-5 flex flex-1 flex-col justify-center space-y-5">
                @foreach ($breakdownKeys as $category)
                    @php
                        $bytes = (int) ($storageByCategory[$category] ?? 0);
                        $share = $breakdownTotal > 0 ? (int) round(($bytes / $breakdownTotal) * 100) : 0;
                        $barWidth = $breakdownTotal > 0 ? max(4, $share) : 0;
                    @endphp
                    <div class="space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                            <span class="font-medium" style="color: var(--theme-header-text-color);">{{ $categoryLabels[$category] }}</span>
                            <span style="color: var(--theme-muted-text-color);">
                                @if ($breakdownTotal > 0)
                                    {{ $formatBytes($bytes) }} — {{ $share }}%
                                @else
                                    {{ $formatBytes($bytes) }}
                                @endif
                            </span>
                        </div>
                        <div class="h-2.5 overflow-hidden rounded-full" style="background: rgba(var(--theme-border-color-rgb), 0.28);">
                            <div class="h-full rounded-full" style="width: {{ $barWidth }}%; background: {{ $categoryColors[$category] }};"></div>
                        </div>
                    </div>
                @endforeach
                @if ($breakdownTotal <= 0)
                    <p class="text-sm" style="color: var(--theme-muted-text-color);">{{ __('Upload videos or images to see how storage is split.') }}</p>
                @endif
            </div>
        </div>
    </div>

    <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([
            ['value' => number_format((int) ($metrics['total'] ?? 0)), 'label' => __('All entries')],
            ['value' => number_format((int) ($metrics['files'] ?? 0)), 'label' => __('Files')],
            ['value' => number_format((int) ($metrics['folders'] ?? 0)), 'label' => __('Folders')],
            ['value' => $averageFileLabel, 'label' => __('Avg file size')],
        ] as $stat)
            <div
                class="rounded-[1.1rem] border px-4 py-4 text-center"
                style="border-color: rgba(var(--theme-border-color-rgb), 0.45); background: color-mix(in srgb, var(--theme-surface-overlay) 90%, transparent);"
            >
                <p class="text-[1.35rem] font-semibold tracking-[-0.03em]" style="color: var(--theme-header-text-color);">{{ $stat['value'] }}</p>
                <p class="mt-1 text-xs" style="color: var(--theme-muted-text-color);">{{ $stat['label'] }}</p>
            </div>
        @endforeach
    </div>
</section>