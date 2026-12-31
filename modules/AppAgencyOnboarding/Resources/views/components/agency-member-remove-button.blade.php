@props([
    'memberId',
    'memberName',
    'memberTeams' => '',
])

@php
    $memberId = (int) $memberId;
    $openEvent = 'agency-member-remove-open-'.$memberId;
    $closeEvent = 'agency-member-remove-close-'.$memberId;
    $actionDeleteStyle = 'border-color: rgba(248,113,113,0.45); background: rgba(239,68,68,0.14); color: rgb(248,113,113);';
@endphp

@if (Route::has('portal.dashboard.members.remove'))
    <span class="inline-flex shrink-0 items-center">
        <button
            type="button"
            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border transition hover:brightness-110"
            style="{{ $actionDeleteStyle }}"
            title="{{ __('Remove member') }}"
            x-on:click.stop="$dispatch(@js($openEvent))"
        >
            <i class="fa-solid fa-trash-can text-xs"></i>
        </button>
    </span>

    @once('agency-member-remove-modal-'.$memberId)
        <x-ui.modal
            class="contents"
            width="sm"
            :open-event="$openEvent"
            :close-event="$closeEvent"
            :title="__('Remove member?')"
            :description="__('They will lose access to all teams in your agency workspace.')"
        >
            <div
                class="rounded-[1rem] border px-4 py-3 text-sm leading-6"
                style="border-color: rgba(var(--theme-border-color-rgb), 0.55); background: color-mix(in srgb, var(--theme-surface-base) 90%, transparent); color: var(--theme-muted-text-color);"
            >
                <p class="font-semibold" style="color: var(--theme-header-text-color);">{{ $memberName }}</p>
                @if (filled($memberTeams))
                    <p class="mt-1 truncate">{{ __('Teams: :teams', ['teams' => $memberTeams]) }}</p>
                @endif
            </div>

            <x-slot:footer>
                <div class="flex w-full flex-wrap items-center justify-end gap-2">
                    <x-ui.button
                        type="button"
                        variant="outline"
                        x-on:click="open = false"
                    >
                        {{ __('Cancel') }}
                    </x-ui.button>
                    <form method="post" action="{{ route('portal.dashboard.members.remove') }}" class="inline-flex" data-navigate="false">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="member_user_id" value="{{ $memberId }}">
                        <x-ui.button type="submit" variant="danger">
                            {{ __('Remove member') }}
                        </x-ui.button>
                    </form>
                </div>
            </x-slot:footer>
        </x-ui.modal>
    @endonce
@endif