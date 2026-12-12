@props([
    'project',
    'canDelete' => false,
])

@php
    $canUpdate = \Illuminate\Support\Facades\Route::has('portal.projects.update')
        && auth()->check()
        && ! auth()->user()->isTeamProvisionedMember();
@endphp

@if ($project)
    <div
        class="mb-0.5 flex min-w-0 items-center gap-2 rounded-[0.7rem] px-2 py-2"
        x-bind:style="renaming ? 'color: var(--theme-header-text-color);' : 'background-color: color-mix(in srgb, var(--theme-accent) 14%, var(--theme-surface-overlay)); color: var(--theme-header-text-color); box-shadow: 0 12px 24px -18px rgba(15,23,42,0.22);'"
        x-data="{
            @include('appagencyonboarding::components.project-picker-rename-alpine', ['project' => $project])
        }"
        @agency-project-renamed.window="if ($event.detail?.id === projectId) { applyRename($event.detail); renaming = false; }"
        aria-current="true"
    >
        <span
            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[0.65rem] text-[10px] font-bold text-white"
            style="background: var(--theme-accent);"
            x-text="initialLetter"
        ></span>

        <div
            class="flex min-w-0 flex-1 items-center gap-2"
            x-show="!renaming"
        >
            <span class="min-w-0 flex-1 truncate text-sm font-semibold" style="color: inherit;" x-bind:title="savedName" x-text="savedName"></span>
            @if ($canUpdate)
                <button
                    type="button"
                    class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[0.55rem] transition hover:opacity-80"
                    style="color: var(--theme-muted-text-color);"
                    title="{{ __('Rename project') }}"
                    x-on:click.stop="startRename()"
                >
                    <i class="fa-solid fa-pen text-[12px] opacity-80"></i>
                </button>
            @endif
            @include('appagencyonboarding::components.project-picker-delete-button', [
                'project' => $project,
                'canDelete' => $canDelete,
                'variant' => 'header-active',
            ])
        </div>

        @if ($canUpdate)
            <form
                x-show="renaming"
                method="post"
                action="{{ route('portal.projects.update') }}"
                class="flex min-w-0 flex-1 items-center gap-2"
                x-on:click.stop
                x-on:submit.prevent="submitRename($event)"
                x-on:keydown.escape.prevent="cancelRename()"
            >
                @csrf
                @method('PATCH')
                <input type="hidden" name="project_id" value="{{ $project->id }}">
                <input
                    type="text"
                    name="name"
                    x-ref="nameInput"
                    x-model="name"
                    required
                    maxlength="100"
                    minlength="2"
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
@endif