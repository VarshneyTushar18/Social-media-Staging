<x-ui.dialog :title="__('Delete agency :name?', ['name' => $agency->displayName()])" width="md" dismissible>
    <x-slot:trigger>
        <button id="agency-delete-{{ $agency->id }}" type="button" class="hidden"></button>
    </x-slot:trigger>

    @if ($isInternal)
        <p class="text-sm text-red-600">{{ __('This is the platform owner account and cannot be deleted.') }}</p>
    @elseif ($paidBlock)
        <p class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-900/40 dark:bg-amber-950/30 dark:text-amber-100">
            {{ __('Active subscription: :plan. Cancel billing first. Delete unlocks once the subscription ends.', ['plan' => $agency->planLabel()]) }}
        </p>
    @else
        <p class="text-sm" style="color: var(--theme-muted-text-color);">{{ __('Choose what happens to this agency and its owner.') }}</p>

        <div class="mt-3 space-y-2" role="radiogroup" aria-label="{{ __('Delete option') }}">
            <label
                class="flex cursor-pointer items-start gap-3 rounded-xl border p-3"
                style="border-color: var(--theme-border-color);"
                x-bind:style="$wire.deleteMode === 'archive' ? 'border-color: var(--theme-accent, #2563eb); background: rgba(37, 99, 235, 0.06);' : 'border-color: var(--theme-border-color);'"
            >
                <input type="radio" wire:model="deleteMode" value="archive" class="mt-1" />
                <span>
                    <span class="block text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ __('Archive agency only') }}</span>
                    <span class="mt-0.5 block text-xs leading-5" style="color: var(--theme-muted-text-color);">{{ __('Removes the agency from this list. The owner account, team members, projects and data are kept, and the owner can still sign in.') }}</span>
                </span>
            </label>

            <label
                class="flex cursor-pointer items-start gap-3 rounded-xl border p-3"
                style="border-color: var(--theme-border-color);"
                x-bind:style="$wire.deleteMode === 'everything' ? 'border-color: #dc2626; background: rgba(220, 38, 38, 0.06);' : 'border-color: var(--theme-border-color);'"
            >
                <input type="radio" wire:model="deleteMode" value="everything" class="mt-1" />
                <span>
                    <span class="block text-sm font-semibold text-red-600">{{ __('Delete everything') }}</span>
                    <span class="mt-0.5 block text-xs leading-5" style="color: var(--theme-muted-text-color);">{{ __('Permanently deletes the owner account (:email), team member accounts, projects, teams, posts, files, social accounts, websites and SEO data. This cannot be undone.', ['email' => $agency->owner?->email ?? __('unknown')]) }}</span>
                </span>
            </label>
        </div>

        @php $impactCounts = $impactCounts ?? []; @endphp
        @if ($impactCounts !== [])
            <ul class="mt-3 list-inside list-disc text-sm" style="color: var(--theme-header-text-color);">
                <li>{{ __('Teams') }}: {{ number_format($impactCounts['teams'] ?? 0) }}</li>
                <li>{{ __('Members') }}: {{ number_format($impactCounts['members'] ?? 0) }}</li>
                <li>{{ __('Social accounts') }}: {{ number_format($impactCounts['social_accounts'] ?? 0) }}</li>
                <li>{{ __('Posts') }}: {{ number_format($impactCounts['posts'] ?? 0) }}</li>
            </ul>
        @endif

        <x-ui.input wire:model="deleteConfirmName" type="text" class="mt-4" :label="__('Type agency name to confirm')" :placeholder="$agency->displayName()" />

        <x-ui.button type="button" variant="outline" class="mt-3 w-full" x-on:click="open = false; document.getElementById('agency-suspend-{{ $agency->id }}')?.click()">{{ __('Suspend instead') }}</x-ui.button>
    @endif

    <x-slot:footer>
        <div class="flex justify-end gap-3">
            <x-ui.button type="button" variant="outline" x-on:click="open = false">{{ __('Cancel') }}</x-ui.button>
            @if (! $isInternal && ! $paidBlock)
                <x-ui.button
                    type="button"
                    variant="danger"
                    wire:click="softDeleteAgency({{ $agency->id }})"
                    x-on:click="open = false"
                    x-bind:disabled="($wire.deleteConfirmName || '').trim() !== @js($agency->displayName()).trim()"
                >
                    <span x-show="$wire.deleteMode !== 'everything'">{{ __('Archive agency') }}</span>
                    <span x-show="$wire.deleteMode === 'everything'" x-cloak>{{ __('Delete everything') }}</span>
                </x-ui.button>
            @endif
        </div>
    </x-slot:footer>
</x-ui.dialog>