@props([
    'team',
    'canEdit' => false,
    'canDelete' => false,
    'defaultDeleteBlocked' => false,
])

@php
    $canUpdate = $canEdit && \Illuminate\Support\Facades\Route::has('portal.teams.owned.update');
@endphp

<div
    class="mb-0.5 flex min-w-0 items-center gap-2 rounded-[0.7rem] px-2 py-2"
    x-bind:class="renaming ? '' : 'bg-slate-950 text-white shadow-[0_12px_24px_-18px_rgba(15,23,42,0.4)] dark:bg-white dark:text-slate-950'"
    x-data="{
        @include('appteams::components.team-picker-rename-alpine', ['team' => $team])
    }"
    @workspace-team-renamed.window="if ($event.detail?.id === teamId) { applyRename($event.detail); renaming = false; }"
    aria-current="true"
>
    <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[0.65rem] bg-white/10 dark:bg-slate-900/8">
        <i class="fa-solid fa-users-gear text-[13px]"></i>
    </span>

    <div class="flex min-w-0 flex-1 items-center gap-2" x-show="!renaming">
        <span class="min-w-0 flex-1">
            <span class="block truncate text-sm font-semibold" x-bind:title="savedName" x-text="savedName"></span>
            <span class="mt-0.5 block text-[11px] font-semibold uppercase tracking-[0.16em] opacity-70">{{ __('Active workspace') }}</span>
        </span>
        @if ($canUpdate)
            <button
                type="button"
                class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[0.55rem] transition hover:bg-white/10 dark:hover:bg-slate-950/10"
                title="{{ __('Rename team') }}"
                x-on:click.stop="startRename()"
            >
                <i class="fa-solid fa-pen text-[12px] opacity-80"></i>
            </button>
        @endif
        @include('appteams::components.team-picker-delete-button', [
            'team' => $team,
            'canDelete' => $canDelete,
            'defaultDeleteBlocked' => $defaultDeleteBlocked,
        ])
    </div>

    @if ($canUpdate)
        <form
            x-show="renaming"
            method="post"
            action="{{ route('portal.teams.owned.update') }}"
            class="flex min-w-0 flex-1 items-center gap-2"
            x-on:click.stop
            x-on:submit.prevent="submitRename($event)"
            x-on:keydown.escape.prevent="cancelRename()"
        >
            @csrf
            @method('PATCH')
            <input type="hidden" name="team_id" value="{{ $team->id }}">
            <input
                type="text"
                name="name"
                x-ref="nameInput"
                x-model="name"
                required
                maxlength="255"
                class="min-w-0 flex-1 rounded-[0.65rem] border-2 px-3 py-2 text-sm font-semibold outline-none"
                style="border-color: var(--theme-accent); background-color: var(--theme-input-surface); color: var(--theme-input-text); box-shadow: 0 0 0 3px color-mix(in srgb, var(--theme-accent) 22%, transparent);"
            />
            <button
                type="submit"
                class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[0.55rem] transition hover:opacity-90 disabled:opacity-50"
                title="{{ __('Save') }}"
                x-bind:disabled="saving"
            >
                <i class="fa-solid fa-check text-[14px] text-emerald-500"></i>
            </button>
            <button
                type="button"
                class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[0.55rem] transition hover:opacity-80"
                title="{{ __('Cancel') }}"
                x-on:click.prevent="cancelRename()"
            >
                <i class="fa-solid fa-xmark text-[14px]" style="color: var(--theme-muted-text-color);"></i>
            </button>
        </form>
    @endif
</div>