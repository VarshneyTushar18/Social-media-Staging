@props([
    'team',
    'canDelete' => false,
    'defaultDeleteBlocked' => false,
])

@php
    $teamId = (int) $team->id;
    $openEvent = 'workspace-team-delete-open-'.$teamId;
    $closeEvent = 'workspace-team-delete-close-'.$teamId;
@endphp

@if ($defaultDeleteBlocked)
    <button
        type="button"
        class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[0.55rem] transition hover:bg-white/10 dark:hover:bg-slate-950/10"
        title="{{ __('Delete team') }}"
        x-on:click.stop="window.dispatchEvent(new CustomEvent('app-toast', { detail: { type: 'error', message: @js(__('You can\'t delete this team.')) } }))"
    >
        <i class="fa-solid fa-trash-can text-[12px] opacity-80"></i>
    </button>
@elseif ($canDelete && \Illuminate\Support\Facades\Route::has('portal.teams.owned.destroy'))
    <button
        type="button"
        class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[0.55rem] transition hover:bg-white/10 dark:hover:bg-slate-950/10"
        title="{{ __('Delete team') }}"
        x-on:click.stop="$dispatch(@js($openEvent))"
    >
        <i class="fa-solid fa-trash-can text-[12px] opacity-80"></i>
    </button>

    @once('workspace-team-delete-modal-'.$teamId)
        <x-ui.modal
            width="sm"
            :open-event="$openEvent"
            :close-event="$closeEvent"
            :title="__('Delete team?')"
            :description="__('Members, invites, and team data will be removed permanently. This cannot be undone.')"
        >
            <div
                class="rounded-[1rem] border px-4 py-3 text-sm leading-6"
                style="border-color: rgba(var(--theme-border-color-rgb), 0.55); background: color-mix(in srgb, var(--theme-surface-base) 90%, transparent); color: var(--theme-muted-text-color);"
            >
                <p class="font-semibold" style="color: var(--theme-header-text-color);">{{ $team->name }}</p>
                @if (filled($team->description))
                    <p class="mt-1 truncate">{{ $team->description }}</p>
                @endif
            </div>

            <x-slot:footer>
                <div class="flex w-full flex-wrap items-center justify-end gap-2">
                    <x-ui.button type="button" variant="outline" x-on:click="open = false">
                        {{ __('Cancel') }}
                    </x-ui.button>
                    <form method="post" action="{{ route('portal.teams.owned.destroy') }}" class="inline-flex">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="team_id" value="{{ $teamId }}">
                        <x-ui.button type="submit" variant="danger">
                            {{ __('Delete team') }}
                        </x-ui.button>
                    </form>
                </div>
            </x-slot:footer>
        </x-ui.modal>
    @endonce
@endif