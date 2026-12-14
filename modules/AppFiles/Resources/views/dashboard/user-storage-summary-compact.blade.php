@php
    $storageBytes = (int) ($metrics['storage_bytes'] ?? 0);
    $limitMb = (int) ($metrics['limit_mb'] ?? 0);
    $limitBytes = $limitMb > 0 ? $limitMb * 1024 * 1024 : 0;
    $usagePercent = $limitBytes > 0 ? min(100, (int) round(($storageBytes / $limitBytes) * 100)) : null;

    $formatBytes = static function (int $bytes): string {
        if ($bytes >= 1073741824) {
            $gb = $bytes / 1073741824;

            return (fmod($gb, 1.0) === 0.0 ? number_format($gb) : number_format($gb, 1)).' GB';
        }

        if ($bytes >= 1048576) {
            $mb = $bytes / 1048576;

            return (fmod($mb, 1.0) === 0.0 ? number_format($mb) : number_format($mb, 1)).' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1).' KB';
        }

        return $bytes.' B';
    };

    $formatLimitMb = static function (int $megabytes): string {
        if ($megabytes <= 0) {
            return __('Unlimited');
        }

        if ($megabytes >= 1024 && $megabytes % 1024 === 0) {
            return number_format($megabytes / 1024).' GB';
        }

        if ($megabytes >= 1024) {
            return number_format($megabytes / 1024, 1).' GB';
        }

        return number_format($megabytes).' MB';
    };

    $storageLabel = $formatBytes($storageBytes);
    $limitLabel = $formatLimitMb($limitMb);
    $averageFileBytes = (int) ($metrics['average_file_bytes'] ?? 0);
    $averageFileLabel = $formatBytes($averageFileBytes);
@endphp

<section class="flex h-full flex-col overflow-hidden rounded-[1.55rem] border p-4 sm:p-5" style="border-color: rgba(var(--theme-border-color-rgb),0.55); background: var(--theme-card-background); box-shadow: 0 22px 50px -44px rgba(15,23,42,0.14);">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <p class="text-[11px] font-semibold uppercase tracking-[0.2em]" style="color: var(--theme-muted-text-color);">{{ __('Storage') }}</p>
        <x-ui.button :href="$item['route'] ?? route('portal.files.index')" size="sm" variant="outline" wire:navigate>
            {{ __('Open files') }}
        </x-ui.button>
    </div>

    <p class="mt-4 text-[1.65rem] font-semibold tracking-[-0.04em] leading-tight" style="color: var(--theme-header-text-color);">
        {{ $storageLabel }}
        <span class="text-lg font-medium" style="color: var(--theme-muted-text-color);">{{ __('of :limit used', ['limit' => $limitLabel]) }}</span>
    </p>

    <div class="mt-4 h-2 overflow-hidden rounded-full" style="background: rgba(var(--theme-border-color-rgb),0.28);">
        <div class="h-full rounded-full" style="width: {{ $usagePercent ?? 8 }}%; background: linear-gradient(90deg, rgba(var(--theme-accent-rgb),0.9), rgba(var(--theme-accent-rgb),0.55));"></div>
    </div>

    <div class="mt-5 grid gap-3 sm:grid-cols-3">
        <div class="rounded-[1rem] border px-4 py-3 text-center" style="border-color: rgba(var(--theme-border-color-rgb),0.45); background: color-mix(in srgb, var(--theme-surface-overlay) 92%, transparent);">
            <p class="text-xl font-semibold" style="color: var(--theme-header-text-color);">{{ number_format((int) ($metrics['files'] ?? 0)) }}</p>
            <p class="mt-1 text-xs" style="color: var(--theme-muted-text-color);">{{ __('Files') }}</p>
        </div>
        <div class="rounded-[1rem] border px-4 py-3 text-center" style="border-color: rgba(var(--theme-border-color-rgb),0.45); background: color-mix(in srgb, var(--theme-surface-overlay) 92%, transparent);">
            <p class="text-xl font-semibold" style="color: var(--theme-header-text-color);">{{ number_format((int) ($metrics['folders'] ?? 0)) }}</p>
            <p class="mt-1 text-xs" style="color: var(--theme-muted-text-color);">{{ __('Folders') }}</p>
        </div>
        <div class="rounded-[1rem] border px-4 py-3 text-center" style="border-color: rgba(var(--theme-border-color-rgb),0.45); background: color-mix(in srgb, var(--theme-surface-overlay) 92%, transparent);">
            <p class="text-xl font-semibold" style="color: var(--theme-header-text-color);">{{ $averageFileLabel }}</p>
            <p class="mt-1 text-xs" style="color: var(--theme-muted-text-color);">{{ __('Average size') }}</p>
        </div>
    </div>
</section>