<div class="grid gap-4 xl:grid-cols-2">
    <div class="rounded-[1.25rem] border" style="border-color: rgba(var(--theme-border-color-rgb), 0.68); background-color: color-mix(in srgb, var(--theme-surface-overlay) 98%, transparent);">
        <div class="border-b px-5 py-4" style="border-color: rgba(var(--theme-border-color-rgb), 0.68);">
            <p class="text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ __('Approval queue') }}</p>
            <p class="mt-1 text-sm" style="color: var(--theme-muted-text-color);">{{ __('Filter by agent to review what is waiting.') }}</p>
        </div>
        <div class="flex flex-wrap gap-2 px-5 pt-4">
            @foreach ($approvalAgentFilters as $filterKey => $filter)
                @php
                    $filterLabel = is_array($filter) ? (string) ($filter['label'] ?? '') : (string) $filter;
                    $filterComingSoon = is_array($filter) && (bool) ($filter['coming_soon'] ?? false);
                    $filterActive = $approval_agent_filter === $filterKey;
                @endphp
                @if ($filterComingSoon)
                    <span
                        class="inline-flex cursor-not-allowed items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-xs font-semibold opacity-70"
                        style="border-color: rgba(var(--theme-border-color-rgb), 0.45); color: var(--theme-muted-text-color);"
                        title="{{ __('Coming soon') }}"
                    >
                        {{ $filterLabel }}
                        <span class="text-[10px] font-bold uppercase tracking-[0.12em]">{{ __('Soon') }}</span>
                    </span>
                @else
                    <button
                        type="button"
                        wire:click="$set('approval_agent_filter', '{{ $filterKey }}')"
                        class="rounded-full border px-3.5 py-1.5 text-xs font-semibold transition"
                        style="{{ $filterActive
                            ? 'border-color: rgba(59,130,246,0.35); background-color: rgba(59,130,246,0.14); color: var(--theme-header-text-color);'
                            : 'border-color: rgba(var(--theme-border-color-rgb), 0.55); color: var(--theme-muted-text-color);' }}"
                    >
                        {{ $filterLabel }}
                    </button>
                @endif
            @endforeach
        </div>
        <div class="divide-y px-2 py-2" style="divide-color: rgba(var(--theme-border-color-rgb), 0.68);">
            @forelse ($approvalQueueItems as $item)
                <div class="flex flex-col gap-3 px-3 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ $item['title'] }}</p>
                        <p class="mt-1 text-sm" style="color: var(--theme-muted-text-color);">{{ $item['subtitle'] }}</p>
                    </div>
                    @if ($canApprovePosts && ($item['can_decide'] ?? true))
                        <x-ui.button type="button" size="sm" wire:click="approveReview({{ (int) $item['id'] }})" wire:loading.attr="disabled" wire:target="approveReview({{ (int) $item['id'] }})">
                            <span wire:loading.remove wire:target="approveReview({{ (int) $item['id'] }})">{{ __('Approve') }}</span>
                            <span wire:loading wire:target="approveReview({{ (int) $item['id'] }})">{{ __('Approving…') }}</span>
                        </x-ui.button>
                    @endif
                </div>
            @empty
                <div class="px-3 py-10">
                    <x-ui.empty icon="fa-solid fa-certificate" :title="__('No approval items yet')" :description="__('Publishing and agent approvals will appear here once members submit work for review.')" />
                </div>
            @endforelse
        </div>
    </div>

    <div class="rounded-[1.25rem] border" style="border-color: rgba(var(--theme-border-color-rgb), 0.68); background-color: color-mix(in srgb, var(--theme-surface-overlay) 98%, transparent);">
        <div class="border-b px-5 py-4" style="border-color: rgba(var(--theme-border-color-rgb), 0.68);">
            <p class="text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ __('Team discussion') }}</p>
            <p class="mt-1 text-sm" style="color: var(--theme-muted-text-color);">{{ __('Comments on approval items appear here.') }}</p>
        </div>
        <div class="p-5">
            @forelse ($comments as $comment)
                <div class="mb-4 border-b pb-4 last:mb-0 last:border-b-0 last:pb-0" style="border-color: rgba(var(--theme-border-color-rgb), 0.5);">
                    <p class="text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ $comment->author_name ?: __('Unknown') }}</p>
                    <p class="mt-1 text-sm" style="color: var(--theme-muted-text-color);">{{ $comment->title }}</p>
                    @if (! empty($comment->message))
                        <p class="mt-2 text-sm leading-6" style="color: var(--theme-muted-text-color);">{{ $comment->message }}</p>
                    @endif
                </div>
            @empty
                <div class="rounded-[1rem] border border-dashed px-6 py-10 text-center" style="border-color: rgba(var(--theme-border-color-rgb), 0.55);">
                    <p class="text-sm font-medium" style="color: var(--theme-muted-text-color);">{{ __('No discussion yet.') }}</p>
                    <p class="mt-2 text-sm" style="color: var(--theme-muted-text-color);">{{ __('Comments will appear once the team starts collaborating.') }}</p>
                </div>
            @endforelse
        </div>
    </div>
</div>