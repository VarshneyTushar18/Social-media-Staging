@php
    $metricCards = [
        ['label' => __('Agencies'), 'value' => number_format($metrics['agencies']), 'description' => __('Accounts where the onboarding user is the agency owner.'), 'tone' => '#1e4d8c', 'progress' => 100],
        ['label' => __('Active'), 'value' => number_format($metrics['active']), 'description' => __('Agencies with a plan.'), 'tone' => '#2f7d4a', 'progress' => $metrics['agencies'] > 0 ? max(8, (int) round(($metrics['active'] / $metrics['agencies']) * 100)) : 8],
        ['label' => __('Teams'), 'value' => number_format($metrics['teams']), 'description' => __('Teams under agencies.'), 'tone' => '#e8913a', 'progress' => $metrics['teams'] > 0 ? 100 : 8],
        ['label' => __('Members'), 'value' => number_format($metrics['members']), 'description' => __('Members across agencies.'), 'tone' => '#5c6b82', 'progress' => $metrics['members'] > 0 ? 100 : 8],
    ];
@endphp

<div class="agency-directory-digierp mx-auto max-w-[88rem] space-y-6">
    <style>
        .agency-directory-digierp {
            --digierp-navy: #1e4d8c;
            --digierp-navy-rgb: 30, 77, 140;
            --digierp-blue: #2f6fdd;
            --digierp-blue-soft: #e8f1fb;
            --digierp-orange: #e8913a;
            --digierp-orange-soft: #fff3e6;
            --digierp-red: #c84b4b;
            --digierp-red-soft: #fdecec;
            --digierp-surface: #f3f5f8;
            --digierp-row-border: #e6ebf2;
        }

        html[data-theme-resolved='dark'] .agency-directory-digierp {
            --digierp-blue-soft: rgba(47, 111, 221, 0.14);
            --digierp-orange-soft: rgba(232, 145, 58, 0.14);
            --digierp-red-soft: rgba(200, 75, 75, 0.14);
            --digierp-surface: rgba(15, 23, 42, 0.45);
            --digierp-row-border: rgba(148, 163, 184, 0.16);
        }

        .agency-directory-digierp .agency-directory-panel {
            overflow: hidden;
            border: 1px solid var(--digierp-row-border);
            border-radius: 0.35rem;
            background: var(--theme-surface-base);
        }

        .agency-directory-digierp .agency-directory-head {
            display: grid;
            grid-template-columns: minmax(0, 2.2fr) minmax(0, 0.85fr) minmax(0, 0.95fr) minmax(0, 0.9fr) minmax(0, 1.35fr);
            gap: 1rem;
            padding: 0.85rem 1.25rem;
            background: var(--digierp-surface);
            font-size: 0.8125rem;
            font-weight: 600;
            color: #7b8798;
        }

        html[data-theme-resolved='dark'] .agency-directory-digierp .agency-directory-head {
            color: #94a3b8;
        }

        .agency-directory-digierp .agency-directory-row {
            display: grid;
            grid-template-columns: minmax(0, 2.2fr) minmax(0, 0.85fr) minmax(0, 0.95fr) minmax(0, 0.9fr) minmax(0, 1.35fr);
            gap: 1rem;
            align-items: center;
            padding: 1rem 1.25rem;
            border-top: 1px solid var(--digierp-row-border);
        }

        .agency-directory-digierp .agency-avatar {
            display: inline-flex;
            height: 2.35rem;
            width: 2.35rem;
            flex-shrink: 0;
            align-items: center;
            justify-content: center;
            border-radius: 9999px;
            background: var(--digierp-navy);
            font-size: 0.78rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            color: #fff;
        }

        .agency-directory-digierp .agency-icon-action {
            display: inline-flex;
            height: 2rem;
            width: 2rem;
            align-items: center;
            justify-content: center;
            border-radius: 0.2rem;
            border: 1px solid transparent;
            font-size: 0.85rem;
            transition: transform 0.15s ease, background-color 0.15s ease, border-color 0.15s ease;
        }

        .agency-directory-digierp .agency-icon-action:hover {
            transform: translateY(-1px);
        }

        .agency-directory-digierp .agency-icon-action--blue {
            border-color: rgba(var(--digierp-navy-rgb), 0.22);
            background: var(--digierp-blue-soft);
            color: var(--digierp-blue);
        }

        .agency-directory-digierp .agency-icon-action--orange {
            border-color: rgba(232, 145, 58, 0.28);
            background: var(--digierp-orange-soft);
            color: var(--digierp-orange);
        }

        .agency-directory-digierp .agency-icon-action--red {
            border-color: rgba(200, 75, 75, 0.26);
            background: var(--digierp-red-soft);
            color: var(--digierp-red);
        }

        .agency-directory-digierp .agency-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-end;
            gap: 0.35rem;
        }

        @media (max-width: 1023px) {
            .agency-directory-digierp .agency-directory-head {
                display: none;
            }

            .agency-directory-digierp .agency-directory-row {
                grid-template-columns: 1fr;
                gap: 0.75rem;
            }

            .agency-directory-digierp .agency-actions {
                justify-content: flex-start;
            }
        }
    </style>

    <x-ui.page-hero
        :eyebrow="__('Agency workspace')"
        :title="__('Agency')"
        :description="__('Each row is an agency owner who signed up and completed onboarding. New agencies are not created from admin.')"
        :count="$metrics['agencies']"
        icon="fa-solid fa-building-user"
    >
        <x-slot:actions>
            <x-ui.button href="{{ route('admin-users.index') }}" variant="outline" wire:navigate>{{ __('Open users') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-hero>

    <x-ui.metric-strip :items="$metricCards" :show-icons="false" columns="md:grid-cols-2 xl:grid-cols-4" />

    <div class="agency-directory-panel">
        <div class="agency-directory-head">
            <span>{{ __('Agency owner') }}</span>
            <span>{{ __('Status') }}</span>
            <span>{{ __('Plan') }}</span>
            <span>{{ __('Onboarded') }}</span>
            <span class="text-right">{{ __('Actions') }}</span>
        </div>

        @forelse ($rows as $row)
            @php
                $agency = $row['agency'];
                $owner = $agency->owner;
                $canImpersonate = $owner && $authUser?->canImpersonate() && $owner->canBeImpersonatedBy($authUser);
            @endphp
            <div class="agency-directory-row" wire:key="agency-row-{{ $agency->id }}">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="agency-avatar">{{ $agency->ownerInitials() }}</span>
                    <div class="min-w-0">
                        <p class="truncate text-[0.95rem] font-semibold" style="color: var(--theme-header-text-color);">{{ $owner?->name ?? __('No owner linked') }}</p>
                        <p class="truncate text-sm" style="color: var(--theme-muted-text-color);">{{ $owner?->email ?? '—' }}</p>
                    </div>
                </div>

                <div>
                    <x-ui.badge :variant="$agency->statusBadgeVariant()">{{ $agency->statusLabel() }}</x-ui.badge>
                </div>

                <div>
                    <p class="text-sm font-medium" style="color: var(--theme-header-text-color);">{{ $agency->planLabel() }}</p>
                </div>

                <div>
                    <p class="text-sm font-medium" style="color: var(--theme-header-text-color);">{{ $agency->onboardedAt()?->format('Y-m-d') ?? '—' }}</p>
                </div>

                <div class="agency-actions">
                    @if ($canImpersonate)
                        <x-adminuser::agency-icon-action
                            type="button"
                            icon="fa-solid fa-arrow-up-right-from-square"
                            tone="blue"
                            :title="__('Open portal as owner')"
                            x-on:click="document.getElementById('agency-impersonate-{{ $agency->id }}')?.click()"
                        />
                    @elseif ($owner)
                        <x-adminuser::agency-icon-action
                            href="{{ route('admin-users.edit', $owner) }}"
                            icon="fa-solid fa-arrow-up-right-from-square"
                            tone="blue"
                            :title="__('Open owner account')"
                            wire:navigate
                        />
                    @endif

                    <x-adminuser::agency-icon-action
                        type="button"
                        icon="fa-solid fa-building-user"
                        tone="orange"
                        :title="__('Agency detail')"
                        x-on:click="document.getElementById('agency-detail-{{ $agency->id }}')?.click()"
                    />

                    @if ($owner && $authUser?->isSuperAdmin())
                        <x-adminuser::agency-icon-action
                            type="button"
                            icon="fa-solid fa-trash"
                            tone="red"
                            :title="__('Delete agency')"
                            x-on:click="document.getElementById('agency-delete-{{ $agency->id }}')?.click()"
                        />
                    @endif
                </div>

                <x-ui.dialog :title="__('Agency detail')" width="sm" dismissible>
                    <x-slot:trigger>
                        <button id="agency-detail-{{ $agency->id }}" type="button" class="hidden"></button>
                    </x-slot:trigger>

                    <dl class="space-y-3 text-sm">
                        <div class="flex justify-between gap-4">
                            <dt style="color: var(--theme-muted-text-color);">{{ __('Agency owner') }}</dt>
                            <dd class="text-right font-medium" style="color: var(--theme-header-text-color);">{{ $owner?->name ?? '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt style="color: var(--theme-muted-text-color);">{{ __('Total projects') }}</dt>
                            <dd class="font-semibold" style="color: var(--theme-header-text-color);">{{ number_format($row['projects']) }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt style="color: var(--theme-muted-text-color);">{{ __('Total teams') }}</dt>
                            <dd class="font-semibold" style="color: var(--theme-header-text-color);">{{ number_format($row['teams']) }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt style="color: var(--theme-muted-text-color);">{{ __('Total members') }}</dt>
                            <dd class="font-semibold" style="color: var(--theme-header-text-color);">{{ number_format($row['members']) }}</dd>
                        </div>
                    </dl>

                    <x-slot:footer>
                        <div class="flex justify-end">
                            <x-ui.button type="button" variant="outline" x-on:click="open = false">{{ __('Close') }}</x-ui.button>
                        </div>
                    </x-slot:footer>
                </x-ui.dialog>

                @if ($canImpersonate)
                    <x-ui.dialog :title="__('Open portal as this owner?')" :description="__('You will browse the workspace as this agency owner until you return to admin mode.')" width="sm" dismissible>
                        <x-slot:trigger>
                            <button id="agency-impersonate-{{ $agency->id }}" type="button" class="hidden"></button>
                        </x-slot:trigger>
                        <x-slot:footer>
                            <div class="flex justify-end gap-3">
                                <x-ui.button type="button" variant="outline" x-on:click="open = false">{{ __('Cancel') }}</x-ui.button>
                                <form method="POST" action="{{ route('admin-users.impersonate', $owner) }}">
                                    @csrf
                                    <x-ui.button type="submit">{{ __('Continue') }}</x-ui.button>
                                </form>
                            </div>
                        </x-slot:footer>
                    </x-ui.dialog>
                @endif

                @if ($owner && $authUser?->isSuperAdmin())
                    <x-ui.dialog :title="__('Delete this agency?')" :description="__('This permanently removes the agency, all workspace projects, teams, provisioned team members, and the owner account. This cannot be undone.')" width="sm" dismissible>
                        <x-slot:trigger>
                            <button id="agency-delete-{{ $agency->id }}" type="button" class="hidden"></button>
                        </x-slot:trigger>
                        <x-slot:footer>
                            <div class="flex justify-end gap-3">
                                <x-ui.button type="button" variant="outline" x-on:click="open = false">{{ __('Cancel') }}</x-ui.button>
                                <x-ui.button type="button" variant="danger" wire:click="deleteAgency({{ $agency->id }})" x-on:click="open = false">{{ __('Delete') }}</x-ui.button>
                            </div>
                        </x-slot:footer>
                    </x-ui.dialog>
                @endif
            </div>
        @empty
            <div class="px-6 py-12 text-center">
                <x-ui.empty icon="fa-solid fa-building-user" :title="__('No agencies found.')" :description="__('Agencies appear when a user signs up and completes onboarding as the agency owner.')" />
            </div>
        @endforelse
    </div>
</div>