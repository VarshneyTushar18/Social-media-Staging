@props([
    'creditRequestId',
    'memberName',
    'requestSummary' => '',
])

@php
    $creditRequestId = (int) $creditRequestId;
    $openEvent = 'agency-credit-request-reject-open-'.$creditRequestId;
    $closeEvent = 'agency-credit-request-reject-close-'.$creditRequestId;
    $actionRejectStyle = 'border-color: rgba(248,113,113,0.45); background: rgba(239,68,68,0.14); color: rgb(248,113,113);';
@endphp

@if (Route::has('portal.credits.requests.reject') && $creditRequestId > 0)
    <span class="inline-flex shrink-0 items-center">
        <button
            type="button"
            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border transition hover:brightness-110"
            style="{{ $actionRejectStyle }}"
            title="{{ __('Decline credit request') }}"
            x-on:click.stop="$dispatch(@js($openEvent))"
        >
            <i class="fa-solid fa-xmark text-xs"></i>
        </button>
    </span>

    @once('agency-credit-request-reject-modal-'.$creditRequestId)
        <x-ui.modal
            class="contents"
            width="sm"
            :open-event="$openEvent"
            :close-event="$closeEvent"
            :title="__('Decline credit request?')"
            :description="__('The member will not receive these credits. You can approve a new request later.')"
        >
            <div
                class="rounded-[1rem] border px-4 py-3 text-sm leading-6"
                style="border-color: rgba(var(--theme-border-color-rgb), 0.55); background: color-mix(in srgb, var(--theme-surface-base) 90%, transparent); color: var(--theme-muted-text-color);"
            >
                <p class="font-semibold" style="color: var(--theme-header-text-color);">{{ $memberName }}</p>
                @if (filled($requestSummary))
                    <p class="mt-1">{{ $requestSummary }}</p>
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
                    <form method="post" action="{{ route('portal.credits.requests.reject', ['creditRequest' => $creditRequestId]) }}" class="inline-flex" data-navigate="false">
                        @csrf
                        <x-ui.button type="submit" variant="danger">
                            {{ __('Decline request') }}
                        </x-ui.button>
                    </form>
                </div>
            </x-slot:footer>
        </x-ui.modal>
    @endonce
@endif