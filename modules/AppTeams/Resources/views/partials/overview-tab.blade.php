@php
    use Modules\AppTeams\Support\TeamAgentModuleCatalog;

    $chatModuleEnabled = in_array('chat', $enabled_modules, true);
@endphp

<div class="space-y-4">
    @if ($canManageTeam)
        <form wire:submit.prevent="saveTeam" class="space-y-4" data-no-loading id="team-overview-form">
    @endif

    <div class="rounded-[1.25rem] border" style="border-color: rgba(var(--theme-border-color-rgb), 0.68); background-color: color-mix(in srgb, var(--theme-surface-overlay) 98%, transparent);">
            <div class="border-b px-5 py-4 sm:px-6" style="border-color: rgba(var(--theme-border-color-rgb), 0.68);">
                <p class="text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ __('Enabled agents') }}</p>
                <p class="mt-1 text-sm" style="color: var(--theme-muted-text-color);">{{ __('Agents are enabled when you add them to a project. Team capabilities below apply team-wide for everyone on the team.') }}</p>
            </div>
            <div class="grid gap-3 px-5 py-5 sm:grid-cols-2">
                @foreach ($teamAgentCatalog as $agentKey => $agentDefinition)
                    @php
                        $agentComingSoon = TeamAgentModuleCatalog::isAgentUnderDevelopment($agentKey);
                        $agentOn = ! $agentComingSoon && in_array($agentKey, $enabled_agents, true);
                        $agentColor = $agentDefinition['color'] ?? '#2563eb';
                        $agentShort = match ($agentKey) {
                            'social' => 'SM',
                            'seo' => 'SE',
                            'email' => 'EM',
                            'website' => 'WB',
                            default => strtoupper(substr($agentKey, 0, 2)),
                        };
                    @endphp
                    <div
                        class="flex items-center justify-between gap-3 rounded-[1.15rem] border px-4 py-4 transition {{ $agentComingSoon ? 'opacity-75' : '' }}"
                        style="border-color: {{ $agentOn ? 'rgba(var(--theme-accent-rgb), 0.42)' : 'rgba(var(--theme-border-color-rgb), 0.65)' }}; background: {{ $agentOn ? 'rgba(var(--theme-accent-rgb), 0.07)' : 'color-mix(in srgb, var(--theme-surface-base) 90%, transparent)' }};"
                        wire:key="team-agent-card-{{ $agentKey }}"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <span
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-sm font-bold text-white"
                                style="background: {{ $agentColor }};"
                            >
                                {{ $agentShort }}
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ $agentDefinition['label'] }}</p>
                                <p class="mt-0.5 text-xs font-medium" style="color: var(--theme-muted-text-color);">
                                    @if ($agentComingSoon)
                                        {{ __('Coming soon') }}
                                    @else
                                        {{ $agentOn ? __('Active') : __('Off') }}
                                    @endif
                                </p>
                            </div>
                        </div>
                        @if ($agentComingSoon)
                            <span
                                class="inline-flex shrink-0 rounded-full border px-2 py-0.5 text-[10px] font-semibold uppercase tracking-[0.12em]"
                                style="border-color: rgba(var(--theme-border-color-rgb), 0.75); color: var(--theme-muted-text-color);"
                            >
                                {{ __('Soon') }}
                            </span>
                        @else
                            <span
                                class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full border"
                                style="{{ $agentOn ? 'border-color: var(--theme-accent); background-color: var(--theme-accent); color: white;' : 'border-color: rgba(var(--theme-border-color-rgb), 0.7); color: var(--theme-muted-text-color);' }}"
                                aria-hidden="true"
                            >
                                @if ($agentOn)
                                    <i class="fa-solid fa-check text-[10px]"></i>
                                @endif
                            </span>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="border-t px-5 py-5" style="border-color: rgba(var(--theme-border-color-rgb), 0.68);">
                @include('appteams::partials.team-capabilities', ['teamCapabilityGroups' => $teamCapabilityGroups ?? []])
            </div>

            @if ($canManageTeam)
                <div class="flex flex-col gap-4 border-t px-5 py-4 sm:flex-row sm:items-center sm:justify-between" style="border-color: rgba(var(--theme-border-color-rgb), 0.68);">
                    <label class="inline-flex cursor-pointer items-center gap-3" data-no-loading>
                        <input type="checkbox" value="chat" wire:model.defer="enabled_modules" class="peer sr-only" data-no-loading>
                        <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-[0.4rem] border border-slate-300 bg-white text-white shadow-[0_1px_2px_rgba(15,23,42,0.06)] transition-all duration-150 peer-checked:border-[color:var(--theme-accent)] peer-checked:bg-[color:var(--theme-accent)] peer-checked:[&_svg]:opacity-100">
                            <svg viewBox="0 0 16 16" aria-hidden="true" class="h-3.5 w-3.5 opacity-0 transition-opacity duration-150" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2">
                                <path d="M3.5 8.5 6.5 11.5 12.5 4.5" />
                            </svg>
                        </span>
                        <span class="text-sm font-medium" style="color: var(--theme-header-text-color);">{{ __('Team chat (shared across all agents)') }}</span>
                    </label>
                    <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="saveTeam">{{ __('Save team') }}</x-ui.button>
                </div>
            @else
                <div class="border-t px-5 py-4" style="border-color: rgba(var(--theme-border-color-rgb), 0.68);">
                    <p class="text-sm" style="color: var(--theme-muted-text-color);">
                        {{ $chatModuleEnabled ? __('Team chat is enabled for this workspace.') : __('Team chat is disabled for this workspace.') }}
                    </p>
                </div>
            @endif
    </div>

    @if ($canManageTeam)
        </form>
    @endif
</div>