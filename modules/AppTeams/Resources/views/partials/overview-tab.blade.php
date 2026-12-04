@php
    $chatModuleEnabled = in_array('chat', $enabled_modules, true);
@endphp

<div class="space-y-4">
    @if ($canManageTeam)
        <form wire:submit.prevent="saveTeam" class="space-y-4" data-no-loading id="team-overview-form">
    @endif

    <div class="rounded-[1.25rem] border" style="border-color: rgba(var(--theme-border-color-rgb), 0.68); background-color: color-mix(in srgb, var(--theme-surface-overlay) 98%, transparent);">
        <div class="border-b px-5 py-4" style="border-color: rgba(var(--theme-border-color-rgb), 0.68);">
            <p class="text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ __('Team profile') }}</p>
        </div>
        @if ($canManageTeam)
            <div class="space-y-4 px-5 py-5" data-no-loading>
                <x-ui.input wire:model.defer="team_name" name="team_name" :label="__('Team name')" :error="$errors->first('team_name')" />
                <x-ui.textarea wire:model.defer="team_description" name="team_description" :label="__('Description')" rows="4" :error="$errors->first('team_description')">{{ $team_description }}</x-ui.textarea>
            </div>
        @else
            <div class="space-y-4 px-5 py-5">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.18em]" style="color: var(--theme-muted-text-color);">{{ __('Team name') }}</p>
                    <p class="mt-2 text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ $team->name }}</p>
                </div>
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.18em]" style="color: var(--theme-muted-text-color);">{{ __('Description') }}</p>
                    <p class="mt-2 text-sm leading-7" style="color: var(--theme-muted-text-color);">{{ $team->description ?: __('No team description yet.') }}</p>
                </div>
            </div>
        @endif
    </div>

    <div class="rounded-[1.25rem] border" style="border-color: rgba(var(--theme-border-color-rgb), 0.68); background-color: color-mix(in srgb, var(--theme-surface-overlay) 98%, transparent);">
        <div class="border-b px-5 py-4 sm:px-6" style="border-color: rgba(var(--theme-border-color-rgb), 0.68);">
            <p class="text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ __('Enabled agents') }}</p>
            <p class="mt-1 text-sm" style="color: var(--theme-muted-text-color);">{{ __('Choose which agents this workspace can access. All modules for an enabled agent are included.') }}</p>
        </div>
        <div class="grid gap-4 px-5 py-5 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($teamAgentCatalog as $agentKey => $agentDefinition)
                @php
                    $agentOn = in_array($agentKey, $enabled_agents, true);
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
                    class="flex items-center justify-between gap-3 rounded-[1.15rem] border px-4 py-4 transition"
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
                                {{ $agentOn ? __('Active') : __('Off') }}
                            </p>
                        </div>
                    </div>
                    @if ($canManageTeam)
                        <x-ui.checkbox wire:model.live="enabled_agents" :value="$agentKey" minimal data-no-loading />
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

    @if (($accessibleTeams ?? collect())->count() > 1)
        <form wire:submit="switchTeam" class="rounded-[1.25rem] border p-5" style="border-color: rgba(var(--theme-border-color-rgb), 0.68); background-color: color-mix(in srgb, var(--theme-surface-overlay) 98%, transparent);">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ __('Switch team') }}</p>
                    <p class="mt-1 text-sm" style="color: var(--theme-muted-text-color);">{{ __('Jump between owned teams and joined workspaces from here.') }}</p>
                </div>
            </div>
            <div class="mt-4 grid gap-4 sm:grid-cols-[1fr_auto] sm:items-end">
                <x-ui.select wire:model="team" name="team" :label="__('Workspace')">
                    @foreach ($accessibleTeams as $workspaceTeam)
                        <option value="{{ $workspaceTeam->id }}" @selected((int) ($team?->id ?? 0) === (int) $workspaceTeam->id)>
                            {{ $workspaceTeam->name }}
                        </option>
                    @endforeach
                </x-ui.select>
                <x-ui.button type="submit" variant="outline">{{ __('Open') }}</x-ui.button>
            </div>
        </form>
    @endif
</div>