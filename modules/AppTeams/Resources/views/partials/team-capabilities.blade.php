@php
    $capabilityGroups = $teamCapabilityGroups ?? [];
@endphp

@if ($capabilityGroups !== [])
    <div>
        <p class="text-[11px] font-semibold uppercase tracking-[0.18em]" style="color: var(--theme-muted-text-color);">{{ __('Team capabilities') }}</p>
        <p class="mt-1 text-xs leading-6" style="color: var(--theme-muted-text-color);">
            {{ __('These tools apply to everyone on this team for each enabled agent area—not only one agent at a time.') }}
        </p>
        <div class="mt-4 space-y-4">
            @foreach ($capabilityGroups as $group)
                <div wire:key="team-capability-group-{{ $group['key'] ?? $loop->index }}">
                    <p class="text-xs font-semibold uppercase tracking-[0.14em]" style="color: var(--theme-header-text-color);">{{ $group['label'] }}</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($group['capabilities'] as $capabilityLabel)
                            <span
                                class="rounded-full px-2.5 py-1 text-[10px] font-semibold uppercase tracking-[0.14em]"
                                style="background-color: rgba(var(--theme-accent-rgb), 0.08); color: var(--theme-header-text-color);"
                            >
                                {{ $capabilityLabel }}
                            </span>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif