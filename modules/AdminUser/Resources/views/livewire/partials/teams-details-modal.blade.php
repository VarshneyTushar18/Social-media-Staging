@if ($detailsTeam && $detailsWorkspace)
    <div
        class="fixed inset-0 z-[130] flex items-center justify-center p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="team-details-title"
        wire:keydown.escape.window="closeTeamDetails"
    >
        <button type="button" class="absolute inset-0 bg-slate-900/60" wire:click="closeTeamDetails" data-no-loading aria-label="{{ __('Close') }}"></button>

        <div
            class="relative w-full max-w-lg overflow-hidden rounded-2xl border shadow-2xl"
            style="background: var(--theme-surface-base); border-color: var(--theme-border-color);"
        >
            <header class="flex items-center gap-3 border-b px-5 py-4" style="border-color: var(--theme-border-color);">
                <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-white" style="background: #7c3aed;">
                    <i class="fa-solid fa-people-group" aria-hidden="true"></i>
                </span>
                <h2 id="team-details-title" class="min-w-0 flex-1 text-lg font-semibold" style="color: var(--theme-header-text-color);">{{ __('View details') }}</h2>
            </header>

            <div class="space-y-4 p-5">
                <div
                    class="flex items-start gap-4 rounded-xl border p-4"
                    style="border-color: var(--theme-border-color); background: color-mix(in srgb, var(--theme-border-color) 12%, transparent);"
                >
                    <span class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-xl text-white" style="background: #2f6fdd;">
                        <i class="fa-solid fa-building" aria-hidden="true"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <p class="truncate text-base font-semibold" style="color: var(--theme-header-text-color);">{{ $detailsWorkspace['name'] }}</p>
                            <x-ui.badge :variant="$detailsWorkspace['status']['variant'] ?? 'neutral'" class="shrink-0">
                                <span class="inline-flex items-center gap-1.5">
                                    @if (($detailsWorkspace['status']['variant'] ?? '') === 'success')
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                    @endif
                                    {{ $detailsWorkspace['status']['label'] ?? '' }}
                                </span>
                            </x-ui.badge>
                        </div>
                        <p class="mt-1 text-sm" style="color: var(--theme-muted-text-color);">
                            @if ($detailsWorkspace['created_at'])
                                {{ __('Created on :date', ['date' => $detailsWorkspace['created_at']->format('M d, Y')]) }}
                            @else
                                —
                            @endif
                        </p>
                        @if ($detailsWorkspace['owner_name'] !== '' || $detailsWorkspace['owner_email'] !== '')
                            <p class="mt-1 text-sm" style="color: var(--theme-muted-text-color);">
                                {{ __('Owner: :name', ['name' => $detailsWorkspace['owner_name'] !== '' ? $detailsWorkspace['owner_name'] : '—']) }}
                                @if ($detailsWorkspace['owner_email'] !== '')
                                    <span aria-hidden="true"> · </span>{{ $detailsWorkspace['owner_email'] }}
                                @endif
                            </p>
                        @endif
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div
                        class="rounded-xl border p-4"
                        style="border-color: var(--theme-border-color); background: color-mix(in srgb, var(--theme-border-color) 8%, transparent);"
                    >
                        <div class="flex items-center gap-2">
                            <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-white" style="background: #7c3aed;">
                                <i class="fa-solid fa-people-group text-sm" aria-hidden="true"></i>
                            </span>
                            <span class="text-sm font-medium" style="color: var(--theme-muted-text-color);">{{ __('Total teams') }}</span>
                        </div>
                        <p class="mt-3 text-3xl font-bold tracking-tight" style="color: var(--theme-header-text-color);">
                            {{ number_format((int) $detailsWorkspace['teams_count']) }}
                        </p>
                        <p class="mt-1 text-xs" style="color: var(--theme-muted-text-color);">{{ __('In this agency') }}</p>
                    </div>
                    <div
                        class="rounded-xl border p-4"
                        style="border-color: var(--theme-border-color); background: color-mix(in srgb, var(--theme-border-color) 8%, transparent);"
                    >
                        <div class="flex items-center gap-2">
                            <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-white" style="background: #2f6fdd;">
                                <i class="fa-solid fa-user-group text-sm" aria-hidden="true"></i>
                            </span>
                            <span class="text-sm font-medium" style="color: var(--theme-muted-text-color);">{{ __('Total members') }}</span>
                        </div>
                        <p class="mt-3 text-3xl font-bold tracking-tight" style="color: var(--theme-header-text-color);">
                            {{ number_format((int) $detailsWorkspace['members_count']) }}
                        </p>
                        <p class="mt-1 text-xs" style="color: var(--theme-muted-text-color);">{{ __('Across all teams') }}</p>
                    </div>
                </div>
            </div>

            <footer class="flex flex-wrap items-center justify-end gap-2 border-t px-5 py-4" style="border-color: var(--theme-border-color);">
                <x-ui.button type="button" variant="outline" wire:click="closeTeamDetails" data-no-loading>{{ __('Close') }}</x-ui.button>
            </footer>
        </div>
    </div>
@endif