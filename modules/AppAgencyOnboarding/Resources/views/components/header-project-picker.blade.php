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
    $canSwitchRoute = \Illuminate\Support\Facades\Route::has('portal.projects.switch');
    $canAdd = ! $readOnly && \Illuminate\Support\Facades\Route::has('portal.projects.create');
    $canSwitch = ! $readOnly && $canSwitchRoute && $otherProjects->isNotEmpty();
    $onboarding = app(\Modules\AppAgencyOnboarding\Support\AgencyOnboarding::class);
    $canDeleteCurrent = ! $readOnly && auth()->check() && $onboarding->canDeleteProject(auth()->user(), $project);
@endphp

@if ($project)
    <div
        class="relative shrink-0"
        data-portal-tour="project-switcher"
        x-data="{
            open: false,
            projectId: @js((int) $project->id),
            projectName: @js($project->name),
            projectLetter: @js($project->initialLetter()),
        }"
        x-on:keydown.escape.window="open = false"
        @agency-project-renamed.window="if ($event.detail?.id === projectId) { projectName = $event.detail.name; projectLetter = $event.detail.initial_letter; }"
    >
        @if ($readOnly)
            <div
                class="flex h-11 w-[12.25rem] min-w-0 cursor-default items-center gap-2.5 rounded-[0.75rem] border border-slate-200/90 px-3 shadow-[0_12px_24px_-20px_rgba(15,23,42,0.28)] sm:w-[14.5rem] dark:border-slate-800"
                style="background-color: rgba(var(--theme-header-surface-rgb), 0.9); border-color: var(--theme-shell-border-color);"
            >
                <span
                    class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[0.65rem] text-[11px] font-bold text-white"
                    style="background: var(--theme-accent);"
                    x-text="projectLetter"
                ></span>
                <span class="min-w-0 flex-1 text-left">
                    <span class="block text-[10px] font-semibold uppercase tracking-[0.18em]" style="color: var(--theme-muted-text-color);">{{ __('Project') }}</span>
                    <span class="block truncate text-sm font-semibold" style="color: var(--theme-header-text-color);" x-bind:title="projectName" x-text="projectName"></span>
                </span>
            </div>
        @else
        <button
            type="button"
            class="flex h-11 w-[12.25rem] min-w-0 items-center gap-2.5 rounded-[0.75rem] border border-slate-200/90 px-3 shadow-[0_12px_24px_-20px_rgba(15,23,42,0.28)] transition hover:border-slate-300 hover:bg-slate-50 sm:w-[14.5rem] dark:border-slate-800 dark:hover:border-slate-700 dark:hover:bg-slate-900"
            style="background-color: rgba(var(--theme-header-surface-rgb), 0.9); border-color: var(--theme-shell-border-color);"
            x-bind:class="open ? 'border-slate-300 bg-slate-50 dark:border-slate-600 dark:bg-slate-900' : ''"
            x-on:click="open = !open"
            aria-haspopup="listbox"
            x-bind:aria-expanded="open"
        >
            <span
                class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[0.65rem] text-[11px] font-bold text-white"
                style="background: var(--theme-accent);"
                x-text="projectLetter"
            ></span>
            <span class="min-w-0 flex-1 text-left">
                <span class="block text-[10px] font-semibold uppercase tracking-[0.18em]" style="color: var(--theme-muted-text-color);">{{ __('Project') }}</span>
                <span class="block truncate text-sm font-semibold" style="color: var(--theme-header-text-color);" x-bind:title="projectName" x-text="projectName"></span>
            </span>
            <i class="fa-solid fa-chevron-down shrink-0 text-[12px] transition-transform duration-150" style="color: var(--theme-muted-text-color);" x-bind:class="open ? '-rotate-180' : ''"></i>
        </button>

        <div
            x-cloak
            x-show="open"
            x-transition:enter="transition ease-out duration-160"
            x-transition:enter-start="opacity-0 translate-y-1"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-120"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 translate-y-1"
            x-on:click.outside="open = false"
            class="absolute left-0 top-[calc(100%+0.75rem)] z-[130] w-72 max-w-[calc(100vw-2rem)] overflow-hidden rounded-[0.9rem] border p-2 shadow-[0_28px_80px_-28px_rgba(15,23,42,0.32)]"
            style="border-color: var(--theme-shell-border-color); background-color: var(--theme-surface-overlay);"
            role="listbox"
        >
            <div class="px-3 pb-2 pt-1">
                <p class="text-[11px] font-semibold uppercase tracking-[0.2em]" style="color: var(--theme-muted-text-color);">{{ __('Switch project') }}</p>
            </div>

            @include('appagencyonboarding::components.project-picker-current-row', [
                'project' => $project,
                'canDelete' => $canDeleteCurrent,
            ])

            @foreach ($otherProjects as $candidate)
                <form action="{{ route('portal.projects.switch') }}" method="post">
                    @csrf
                    <input type="hidden" name="project_id" value="{{ $candidate->id }}">
                    <button
                        type="submit"
                        class="mb-0.5 flex w-full items-center justify-between rounded-[0.7rem] px-3 py-2.5 text-left text-sm font-medium transition last:mb-0 hover:bg-black/[0.04] dark:hover:bg-white/[0.06]"
                        style="color: var(--theme-header-text-color);"
                        x-on:click="open = false"
                    >
                        <span class="flex min-w-0 items-center gap-2.5">
                            <span
                                class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[0.65rem] text-[10px] font-bold text-white"
                                style="background: var(--theme-accent);"
                            >{{ $candidate->initialLetter() }}</span>
                            <span class="min-w-0 truncate">{{ $candidate->name }}</span>
                        </span>
                    </button>
                </form>
            @endforeach

            @if ($canAdd)
                <div class="mt-1 border-t pt-1" style="border-color: var(--theme-shell-border-color);">
                    <a
                        href="{{ route('portal.projects.create') }}"
                        class="flex w-full items-center gap-2.5 rounded-[0.7rem] px-3 py-2.5 text-sm font-semibold transition hover:bg-black/[0.04] dark:hover:bg-white/[0.06]"
                        style="color: var(--theme-header-text-color);"
                        wire:navigate
                        x-on:click="open = false"
                    >
                        <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[0.65rem] border border-dashed" style="border-color: rgba(var(--theme-border-color-rgb), 0.75); color: var(--theme-muted-text-color);">
                            <i class="fa-solid fa-plus text-[11px]"></i>
                        </span>
                        {{ __('Add project') }}
                    </a>
                </div>
            @endif
        </div>
        @endif
    </div>
@endif