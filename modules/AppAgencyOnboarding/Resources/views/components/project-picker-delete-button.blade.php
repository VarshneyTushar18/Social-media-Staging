@props([
    'project',
    'canDelete' => false,
    'variant' => 'header-active',
])

@php
    $projectId = (int) $project->id;
    $openEvent = 'agency-project-delete-open-'.$projectId;
    $closeEvent = 'agency-project-delete-close-'.$projectId;
    $buttonClass = match ($variant) {
        'sidebar' => 'inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md transition hover:bg-black/[0.05] dark:hover:bg-white/[0.06]',
        default => 'inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[0.55rem] transition hover:bg-white/10 dark:hover:bg-slate-950/10',
    };
    $iconClass = match ($variant) {
        'sidebar' => 'fa-solid fa-trash-can text-[10px]',
        default => 'fa-solid fa-trash-can text-[12px] opacity-80',
    };
@endphp

@if ($canDelete && \Illuminate\Support\Facades\Route::has('portal.projects.destroy'))
    <button
        type="button"
        class="{{ $buttonClass }}"
        title="{{ __('Delete project') }}"
        x-on:click.stop="$dispatch(@js($openEvent))"
    >
        <i class="{{ $iconClass }}" @if ($variant === 'sidebar') style="color: var(--theme-muted-text-color);" @endif></i>
    </button>

    @once('agency-project-delete-modal-'.$projectId)
        <x-ui.modal
            width="sm"
            :open-event="$openEvent"
            :close-event="$closeEvent"
            :title="__('Delete project?')"
            :description="__('This will permanently remove the project and its settings. This cannot be undone.')"
        >
            <div
                class="rounded-[1rem] border px-4 py-3 text-sm leading-6"
                style="border-color: rgba(var(--theme-border-color-rgb), 0.55); background: color-mix(in srgb, var(--theme-surface-base) 90%, transparent); color: var(--theme-muted-text-color);"
            >
                <p class="font-semibold" style="color: var(--theme-header-text-color);">{{ $project->name }}</p>
                @if (filled($project->website))
                    <p class="mt-1 truncate">{{ $project->website }}</p>
                @endif
            </div>

            <x-slot:footer>
                <div class="flex w-full flex-wrap items-center justify-end gap-2">
                    <x-ui.button
                        type="button"
                        variant="outline"
                        x-on:click="$dispatch(@js($closeEvent))"
                    >
                        {{ __('Cancel') }}
                    </x-ui.button>
                    <form method="post" action="{{ route('portal.projects.destroy') }}" class="inline-flex">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="project_id" value="{{ $projectId }}">
                        <x-ui.button type="submit" variant="danger">
                            {{ __('Delete project') }}
                        </x-ui.button>
                    </form>
                </div>
            </x-slot:footer>
        </x-ui.modal>
    @endonce
@endif