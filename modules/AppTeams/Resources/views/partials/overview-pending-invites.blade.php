@if ($canManageInvites)
    <div class="rounded-[1.25rem] border" style="border-color: rgba(var(--theme-border-color-rgb), 0.68); background-color: color-mix(in srgb, var(--theme-surface-overlay) 98%, transparent);">
        <div class="flex flex-col gap-4 border-b px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6" style="border-color: rgba(var(--theme-border-color-rgb), 0.68);">
            <div>
                <p class="text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ __('Pending invites') }}</p>
                <p class="mt-1 text-sm" style="color: var(--theme-muted-text-color);">{{ __('Outstanding join codes and links that have not been redeemed yet.') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.badge variant="primary">{{ number_format($pendingInvites->count()) }} {{ __('active') }}</x-ui.badge>
                <x-ui.button type="button" size="sm" x-on:click="$dispatch('team-invite-modal-open')">
                    <i class="fa-solid fa-user-plus"></i>
                    {{ __('Invite member') }}
                </x-ui.button>
            </div>
        </div>

        @if ($pendingInvites->isEmpty())
            <div class="px-5 py-8 sm:px-6">
                <div class="rounded-[1.15rem] border border-dashed px-6 py-10 text-center" style="border-color: rgba(var(--theme-border-color-rgb), 0.62); background: color-mix(in srgb, var(--theme-surface-base) 88%, transparent);">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full" style="background-color: rgba(var(--theme-accent-rgb), 0.10); color: var(--theme-accent);">
                        <i class="fa-solid fa-envelope-open-text"></i>
                    </div>
                    <p class="mt-4 text-sm font-semibold" style="color: var(--theme-header-text-color);">{{ __('No pending invites') }}</p>
                    <p class="mx-auto mt-2 max-w-md text-sm leading-6" style="color: var(--theme-muted-text-color);">
                        {{ __('Create an invite to share a code, link, or QR code with someone joining this team.') }}
                    </p>
                    <x-ui.button type="button" class="mt-5" x-on:click="$dispatch('team-invite-modal-open')">
                        <i class="fa-solid fa-user-plus"></i>
                        {{ __('Create invite') }}
                    </x-ui.button>
                </div>
            </div>
        @else
            <div class="overflow-x-auto">
                <x-ui.table class="min-w-[48rem] rounded-none border-0 shadow-none">
                    <x-ui.table-head>
                        <x-ui.table-cell head>{{ __('Recipient') }}</x-ui.table-cell>
                        <x-ui.table-cell head>{{ __('Code') }}</x-ui.table-cell>
                        <x-ui.table-cell head>{{ __('Role') }}</x-ui.table-cell>
                        <x-ui.table-cell head>{{ __('Expires') }}</x-ui.table-cell>
                        <x-ui.table-cell head class="text-right">{{ __('Actions') }}</x-ui.table-cell>
                    </x-ui.table-head>
                    <x-ui.table-body>
                        @foreach ($pendingInvites as $invite)
                            <x-ui.table-row wire:key="pending-invite-{{ $invite->id }}">
                                <x-ui.table-cell>
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold" style="color: var(--theme-header-text-color);">{{ $invite->email ?: __('Code-only invite') }}</p>
                                        <p class="mt-0.5 text-xs" style="color: var(--theme-muted-text-color);">{{ __('By :name', ['name' => $invite->inviter?->name ?: __('System')]) }}</p>
                                    </div>
                                </x-ui.table-cell>
                                <x-ui.table-cell>
                                    <span class="font-mono text-sm font-semibold tracking-[0.08em]" style="color: var(--theme-header-text-color);">{{ $invite->invite_code }}</span>
                                </x-ui.table-cell>
                                <x-ui.table-cell>
                                    <x-ui.badge variant="neutral">{{ __(str($invite->role)->headline()->toString()) }}</x-ui.badge>
                                </x-ui.table-cell>
                                <x-ui.table-cell>
                                    <span class="text-sm" style="color: var(--theme-muted-text-color);">{{ $invite->expires_at?->format('M j, Y') ?: '—' }}</span>
                                </x-ui.table-cell>
                                <x-ui.table-cell class="text-right">
                                    <div
                                        class="inline-flex flex-wrap items-center justify-end gap-2"
                                        x-data="{
                                            codeCopied: false,
                                            linkCopied: false,
                                            async copyCode() {
                                                await navigator.clipboard.writeText(@js($invite->invite_code));
                                                this.codeCopied = true;
                                                setTimeout(() => this.codeCopied = false, 1500);
                                            },
                                            async copyLink() {
                                                await navigator.clipboard.writeText(@js($invite->join_url));
                                                this.linkCopied = true;
                                                setTimeout(() => this.linkCopied = false, 1500);
                                            }
                                        }"
                                    >
                                        <x-ui.button type="button" size="sm" variant="outline" x-on:click="copyCode">
                                            <span x-show="!codeCopied">{{ __('Copy code') }}</span>
                                            <span x-show="codeCopied" x-cloak>{{ __('Copied') }}</span>
                                        </x-ui.button>
                                        <x-ui.button type="button" size="sm" variant="outline" x-on:click="copyLink">
                                            <span x-show="!linkCopied">{{ __('Copy link') }}</span>
                                            <span x-show="linkCopied" x-cloak>{{ __('Copied') }}</span>
                                        </x-ui.button>
                                        <x-ui.button
                                            type="button"
                                            size="sm"
                                            variant="danger"
                                            wire:click="deleteInvite({{ $invite->id }})"
                                            wire:confirm="{{ __('Delete this invite?') }}"
                                        >
                                            {{ __('Delete') }}
                                        </x-ui.button>
                                    </div>
                                </x-ui.table-cell>
                            </x-ui.table-row>
                        @endforeach
                    </x-ui.table-body>
                </x-ui.table>
            </div>
        @endif
    </div>
@endif