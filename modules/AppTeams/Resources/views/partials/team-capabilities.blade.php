@php
    $capabilityGroups = $teamCapabilityGroups ?? [];
    $capabilityLayout = $capabilityLayout ?? 'stack';
    $capabilityPresentation = $capabilityPresentation ?? 'default';
    $capabilityGroupTitle = static function (array $group) use ($capabilityPresentation): string {
        $key = (string) ($group['key'] ?? '');

        if ($capabilityPresentation === 'member') {
            return match ($key) {
                'social' => __('Social media'),
                'website' => __('Website builder'),
                'seo' => __('SEO'),
                'workspace' => __('Team workspace'),
                default => (string) ($group['label'] ?? ''),
            };
        }

        return (string) ($group['label'] ?? '');
    };

    $capabilityTagLabel = static function (string $label) use ($capabilityPresentation): string {
        if ($capabilityPresentation !== 'member') {
            return $label;
        }

        $normalized = [
            'Keyword Research' => __('Keyword research'),
            'Site Audit' => __('Site audit'),
            'Rank Tracker' => __('Rank tracker'),
            'Content Optimizer' => __('Content optimizer'),
            'AI Campaign Wizard' => __('AI campaign wizard'),
            'AI Trend Finder' => __('AI trend finder'),
            'AI Competitor Watch' => __('AI competitor watch'),
            'Website audit' => __('Website audit'),
            'Bulk posts' => __('Bulk posts'),
            'AI publishing' => __('AI publishing'),
        ];

        return $normalized[$label] ?? $label;
    };

    $agentCapabilityGroups = collect($capabilityGroups)
        ->reject(fn (array $group) => ($group['key'] ?? '') === 'workspace')
        ->values()
        ->all();

    $workspaceCapabilityGroups = collect($capabilityGroups)
        ->filter(fn (array $group) => ($group['key'] ?? '') === 'workspace')
        ->values()
        ->all();
@endphp

@if ($capabilityGroups !== [])
    @if ($capabilityPresentation === 'member')
        <style>
            .portal-member-capabilities {
                margin-top: 1.5rem;
                padding-top: 1.5rem;
                border-top: 1px solid rgba(var(--theme-border-color-rgb), 0.45);
            }

            .portal-member-capabilities__card {
                border-radius: 0.85rem;
                border: 1px solid rgba(var(--theme-border-color-rgb), 0.62);
                background: color-mix(in srgb, var(--theme-surface-base) 82%, #0b1120 18%);
                padding: 1.15rem 1.2rem;
            }

            .portal-member-capabilities__tag {
                display: inline-flex;
                align-items: center;
                border-radius: 0.4rem;
                padding: 0.35rem 0.7rem;
                font-size: 0.6875rem;
                font-weight: 600;
                line-height: 1.25;
                background: color-mix(in srgb, var(--theme-surface-base) 55%, var(--theme-border-color) 45%);
                color: var(--theme-header-text-color);
            }
        </style>
    @endif

    <div @class([
        'portal-member-capabilities' => $capabilityPresentation === 'member',
        'border-t pt-6 mt-6' => $capabilityPresentation !== 'member',
    ]) @if ($capabilityPresentation !== 'member') style="border-color: rgba(var(--theme-border-color-rgb), 0.45);" @endif>
        <p @class([
            'font-semibold',
            'text-sm' => $capabilityPresentation === 'member',
            'text-[11px] uppercase tracking-[0.16em]' => $capabilityPresentation !== 'member',
        ]) style="color: {{ $capabilityPresentation === 'member' ? 'var(--theme-header-text-color)' : 'var(--theme-muted-text-color)' }};">{{ __('Team capabilities') }}</p>
        <p class="mt-1 text-xs leading-6" style="color: var(--theme-muted-text-color);">
            {{ __('These tools apply to everyone on this team for each enabled agent area—not only one agent at a time.') }}
        </p>

        @if ($capabilityLayout === 'grid')
            <div @class([
                'mt-4 grid gap-4',
                'lg:grid-cols-4' => $capabilityPresentation === 'member',
                'lg:grid-cols-3' => $capabilityPresentation !== 'member',
            ])>
                @foreach ($agentCapabilityGroups as $group)
                    <div
                        wire:key="team-capability-group-{{ $group['key'] ?? $loop->index }}"
                        @class([
                            'portal-member-capabilities__card' => $capabilityPresentation === 'member',
                            'rounded-[1.1rem] border p-4' => $capabilityPresentation !== 'member',
                        ])
                        @if ($capabilityPresentation !== 'member')
                            style="border-color: rgba(var(--theme-border-color-rgb), 0.45); background: color-mix(in srgb, var(--theme-surface-overlay) 90%, transparent);"
                        @endif
                    >
                        <p class="text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ $capabilityGroupTitle($group) }}</p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            @foreach ($group['capabilities'] as $capabilityLabel)
                                <span
                                    @class([
                                        'portal-member-capabilities__tag' => $capabilityPresentation === 'member',
                                        'rounded-lg px-2.5 py-1 text-[11px] font-semibold' => $capabilityPresentation !== 'member',
                                    ])
                                    @if ($capabilityPresentation !== 'member')
                                        style="background-color: rgba(var(--theme-accent-rgb), 0.12); color: var(--theme-header-text-color);"
                                    @endif
                                >
                                    {{ $capabilityTagLabel($capabilityLabel) }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                @if ($capabilityPresentation === 'member')
                    @foreach ($workspaceCapabilityGroups as $group)
                        <div wire:key="team-capability-group-{{ $group['key'] ?? $loop->index }}" class="portal-member-capabilities__card">
                            <p class="text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ $capabilityGroupTitle($group) }}</p>
                            <div class="mt-3 flex flex-wrap gap-2">
                                @foreach ($group['capabilities'] as $capabilityLabel)
                                    <span class="portal-member-capabilities__tag">{{ $capabilityTagLabel($capabilityLabel) }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>

            @if ($capabilityPresentation !== 'member')
                @foreach ($workspaceCapabilityGroups as $group)
                    <div
                        wire:key="team-capability-group-{{ $group['key'] ?? $loop->index }}"
                        class="mt-4 rounded-[1.1rem] border p-4"
                        style="border-color: rgba(var(--theme-border-color-rgb), 0.45); background: color-mix(in srgb, var(--theme-surface-overlay) 90%, transparent);"
                    >
                        <p class="text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ $capabilityGroupTitle($group) }}</p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            @foreach ($group['capabilities'] as $capabilityLabel)
                                <span
                                    class="rounded-lg px-2.5 py-1 text-[11px] font-semibold"
                                    style="background-color: rgba(var(--theme-accent-rgb), 0.1); color: var(--theme-header-text-color);"
                                >
                                    {{ $capabilityTagLabel($capabilityLabel) }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            @endif
        @else
            <div class="mt-4 space-y-4">
                @foreach ($capabilityGroups as $group)
                    <div wire:key="team-capability-group-{{ $group['key'] ?? $loop->index }}">
                        <p class="text-xs font-semibold uppercase tracking-[0.14em]" style="color: var(--theme-header-text-color);">{{ $group['label'] }}</p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach ($group['capabilities'] as $capabilityLabel)
                                <span
                                    class="rounded-lg px-2.5 py-1 text-[11px] font-semibold"
                                    style="background-color: rgba(var(--theme-accent-rgb), 0.1); color: var(--theme-header-text-color);"
                                >
                                    {{ $capabilityLabel }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endif