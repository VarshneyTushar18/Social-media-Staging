@props([
    'context' => null,
])

@php
    $project = $context['project'] ?? null;
    $projects = collect($context['projects'] ?? []);
    $otherProjects = $project
        ? $projects->filter(fn ($candidate) => (int) $candidate->id !== (int) $project->id)->values()
        : $projects;
    $readOnly = (bool) ($context['read_only'] ?? false);
    $canSwitch = ! $readOnly && $otherProjects->isNotEmpty() && \Illuminate\Support\Facades\Route::has('portal.projects.switch');
    $canAdd = ! $readOnly && \Illuminate\Support\Facades\Route::has('portal.projects.create');
    $canRename = ! $readOnly && \Illuminate\Support\Facades\Route::has('portal.projects.update');
    $onboarding = app(\Modules\AppAgencyOnboarding\Support\AgencyOnboarding::class);
    $canDeleteCurrent = ! $readOnly && auth()->check() && $onboarding->canDeleteProject(auth()->user(), $project);
@endphp

@if ($project)
    <div
        class="border-b px-3 pb-3"
        style="border-color: var(--theme-border-color);"
        x-data="{
            open: false,
            @include('appagencyonboarding::components.project-picker-rename-alpine', ['project' => $project])
        }"
        @agency-project-renamed.window="if ($event.detail?.id === projectId) { applyRename($event.detail); renaming = false; }"
        @click.outside="open = false"
    >
        <p
            class="mb-2 px-1 text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-500"
            x-cloak
            x-show="sidebarContentVisible"
        >{{ __('Project') }}</p>

        <div
            class="flex min-w-0 items-center gap-2"
            x-bind:class="sidebarContentVisible ? '' : 'justify-center'"
            x-cloak
            x-show="sidebarContentVisible"
        >
            <span
                class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-[11px] font-bold text-white"
                style="background: var(--theme-accent);"
                x-bind:title="savedName"
                x-text="initialLetter"
            ></span>

            <div class="min-w-0 flex-1" x-show="!renaming">
                @if ($canSwitch)
                    <div
                        class="flex w-full min-w-0 items-center gap-1 rounded-lg border px-2 py-2"
                        style="border-color: rgba(var(--theme-border-color-rgb), 0.65);"
                    >
                        <button
                            type="button"
                            class="min-w-0 flex-1 truncate px-1 text-left text-[13px] font-semibold transition hover:opacity-90"
                            style="color: var(--theme-header-text-color);"
                            x-on:click="open = ! open"
                            x-text="savedName"
                        ></button>
                        @if ($canRename)
                            <button
                                type="button"
                                class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md transition hover:bg-black/[0.05] dark:hover:bg-white/[0.06]"
                                title="{{ __('Rename project') }}"
                                x-on:click.stop="startRename(); open = false;"
                            >
                                <i class="fa-solid fa-pen text-[10px]" style="color: var(--theme-muted-text-color);"></i>
                            </button>
                        @endif
                        @include('appagencyonboarding::components.project-picker-delete-button', [
                            'project' => $project,
                            'canDelete' => $canDeleteCurrent,
                            'variant' => 'sidebar',
                        ])
                        <button
                            type="button"
                            class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md transition hover:bg-black/[0.05] dark:hover:bg-white/[0.06]"
                            x-on:click="open = ! open"
                        >
                            <i class="fa-solid fa-chevron-down text-[9px]" style="color: var(--theme-muted-text-color);" x-bind:class="open ? 'rotate-180' : ''"></i>
                        </button>
                    </div>
                @else
                    <div class="flex min-w-0 items-center gap-1 px-0.5">
                        <p class="min-w-0 flex-1 truncate text-[13px] font-semibold" style="color: var(--theme-header-text-color);" x-text="savedName"></p>
                        @if ($canRename)
                            <button
                                type="button"
                                class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md transition hover:bg-black/[0.05] dark:hover:bg-white/[0.06]"
                                title="{{ __('Rename project') }}"
                                x-on:click.stop="startRename()"
                            >
                                <i class="fa-solid fa-pen text-[10px]" style="color: var(--theme-muted-text-color);"></i>
                            </button>
                        @endif
                        @include('appagencyonboarding::components.project-picker-delete-button', [
                            'project' => $project,
                            'canDelete' => $canDeleteCurrent,
                            'variant' => 'sidebar',
                        ])
                    </div>
                @endif
            </div>

            @if ($canRename)
                <form
                    x-show="renaming"
                    method="post"
                    action="{{ route('portal.projects.update') }}"
                    class="flex min-w-0 flex-1 items-center gap-1"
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
                        class="min-w-0 flex-1 rounded-lg border-2 px-2.5 py-2 text-[13px] font-semibold outline-none"
                        style="border-color: var(--theme-accent); background-color: var(--theme-input-surface); color: var(--theme-input-text); box-shadow: 0 0 0 3px color-mix(in srgb, var(--theme-accent) 22%, transparent);"
                    />
                    <button type="submit" class="inline-flex h-8 w-8 shrink-0 items-center justify-center disabled:opacity-50" title="{{ __('Save') }}" x-bind:disabled="saving">
                        <i class="fa-solid fa-check text-[13px] text-emerald-500"></i>
                    </button>
                    <button type="button" class="inline-flex h-8 w-8 shrink-0 items-center justify-center" title="{{ __('Cancel') }}" x-on:click.prevent="cancelRename()">
                        <i class="fa-solid fa-xmark text-[13px]" style="color: var(--theme-muted-text-color);"></i>
                    </button>
                </form>
            @endif
        </div>

        @if ($canSwitch)
            <div
                x-cloak
                x-show="open && sidebarContentVisible"
                x-transition
                class="mt-2 max-h-40 space-y-0.5 overflow-y-auto rounded-lg border p-1"
                style="border-color: rgba(var(--theme-border-color-rgb), 0.6); background: var(--theme-sidebar-bg);"
            >
                @foreach ($otherProjects as $candidate)
                    <form action="{{ route('portal.projects.switch') }}" method="post">
                        @csrf
                        <input type="hidden" name="project_id" value="{{ $candidate->id }}">
                        <button
                            type="submit"
                            class="flex w-full items-center gap-2 rounded-md px-2 py-1.5 text-left text-[12px] transition hover:bg-black/[0.04] dark:hover:bg-white/[0.05]"
                            style="color: var(--theme-sidebar-text-color);"
                        >
                            <span class="inline-flex h-6 w-6 items-center justify-center rounded text-[9px] font-bold text-white" style="background: var(--theme-accent);">{{ $candidate->initialLetter() }}</span>
                            <span class="truncate">{{ $candidate->name }}</span>
                        </button>
                    </form>
                @endforeach
            </div>
        @endif

        @if ($canAdd)
            <a
                href="{{ route('portal.projects.create') }}"
                class="mt-2 flex w-full items-center justify-center gap-1.5 rounded-lg border border-dashed px-2 py-2 text-[11px] font-semibold transition hover:bg-black/[0.03] dark:hover:bg-white/[0.04]"
                style="border-color: rgba(var(--theme-border-color-rgb), 0.75); color: var(--theme-muted-text-color);"
                x-cloak
                x-show="sidebarContentVisible"
            >
                <i class="fa-solid fa-plus text-[10px]"></i>
                {{ __('Add project') }}
            </a>
        @endif
    </div>
@endif