@php
    $manifest = is_array($sectionManifest ?? null) ? $sectionManifest : [];
    $counts = is_array($sectionRecoveryCounts ?? null) ? $sectionRecoveryCounts : ['total' => 0, 'completed' => 0, 'incomplete' => 0];
    $status = (string) ($sectionGenerationStatus ?? '');
    $hasIncomplete = ($counts['incomplete'] ?? 0) > 0;
@endphp

@if (($showSectionRecovery ?? false) && $manifest !== [] && $hasIncomplete)
    <div class="mx-auto mb-4 w-full max-w-[1400px] px-4 sm:px-6">
        <div
            class="rounded-xl border px-4 py-4 text-sm sm:px-5"
            style="border-color: rgba(var(--theme-border-color-rgb), 0.65); background: var(--theme-surface-overlay); color: var(--theme-text-color);"
            role="status"
        >
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0 space-y-2">
                    <p class="font-semibold">{{ __('Section generation') }}</p>
                    <p style="color: var(--theme-muted-text-color);">
                        {{ __(':completed of :total sections complete', ['completed' => $counts['completed'] ?? 0, 'total' => $counts['total'] ?? 0]) }}
                        @if ($status !== '')
                            · {{ ucfirst($status) }}
                        @endif
                    </p>
                    @if ($hasIncomplete)
                        <p style="color: var(--theme-muted-text-color);">
                            {{ __('Incomplete sections are hidden from the live preview and cannot be published until recovery succeeds.') }}
                        </p>
                    @endif
                </div>
                @if ($hasIncomplete)
                    <x-ui.button
                        type="button"
                        size="sm"
                        variant="secondary"
                        wire:click="retryAllIncompleteSections"
                        wire:loading.attr="disabled"
                        wire:target="retryAllIncompleteSections,retrySection"
                    >
                        <span wire:loading.remove wire:target="retryAllIncompleteSections">{{ __('Retry incomplete') }}</span>
                        <span wire:loading wire:target="retryAllIncompleteSections">{{ __('Retrying…') }}</span>
                    </x-ui.button>
                @endif
            </div>

            @if ($hasIncomplete)
                <ul class="mt-4 space-y-2">
                    @foreach ($manifest as $row)
                        @if (($row['status'] ?? '') === 'completed')
                            @continue
                        @endif
                        <li class="flex flex-col gap-2 rounded-lg border px-3 py-2 sm:flex-row sm:items-center sm:justify-between" style="border-color: rgba(var(--theme-border-color-rgb), 0.45);">
                            <div class="min-w-0">
                                <p class="font-medium">{{ $row['page_name'] ?? '' }} — {{ ($row['name'] ?? '') !== '' ? $row['name'] : ($row['type'] ?? '') }}</p>
                                <p class="text-xs" style="color: var(--theme-muted-text-color);">
                                    {{ __('Status') }}: {{ ucfirst((string) ($row['status'] ?? 'pending')) }}
                                    @if (($row['error'] ?? '') !== '')
                                        · {{ $row['error'] }}
                                    @endif
                                </p>
                            </div>
                            @if ($row['retryable'] ?? false)
                                <x-ui.button
                                    type="button"
                                    size="sm"
                                    variant="secondary"
                                    wire:click="retrySection(@js($row['slot'] ?? ''))"
                                    wire:loading.attr="disabled"
                                    wire:target="retrySection,retryAllIncompleteSections"
                                >
                                    <span wire:loading.remove wire:target="retrySection,retryAllIncompleteSections">{{ __('Retry section') }}</span>
                                    <span wire:loading wire:target="retrySection,retryAllIncompleteSections">{{ __('Retrying…') }}</span>
                                </x-ui.button>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
@endif