@php
    $creditRequestUrl = $creditRequestUrl ?? (Route::has('portal.credits.request') ? route('portal.credits.request') : null);
    $canRequestMoreCredits = ($canRequestMoreCredits ?? false) && filled($creditRequestUrl);
@endphp

@if ($canRequestMoreCredits)
    <x-ui.modal
        width="sm"
        open-event="member-credit-request-open"
        close-event="member-credit-request-close"
        :title="__('More credits')"
        :description="__('Tell your agency owner how many credits you need. A message is optional.')"
    >
        <form id="member-credit-request-form" method="post" action="{{ $creditRequestUrl }}" class="space-y-4" data-navigate="false">
            @csrf
            <x-ui.input
                name="amount"
                type="number"
                min="1"
                step="1"
                :label="__('How many credits?')"
                :value="old('amount')"
                :error="$errors->first('amount')"
                :placeholder="__('e.g. 100')"
                required
            />
            <x-ui.textarea
                name="message"
                :label="__('Message')"
                :help="__('Optional — explain what you need credits for.')"
                :error="$errors->first('message')"
                class="min-h-28"
                placeholder="{{ __('e.g. Need credits for SEO audits this week') }}"
            >{{ old('message') }}</x-ui.textarea>
        </form>

        <x-slot:footer>
            <div class="flex w-full flex-wrap items-center justify-end gap-2">
                <x-ui.button type="button" variant="outline" x-on:click="$dispatch('member-credit-request-close')">
                    {{ __('Cancel') }}
                </x-ui.button>
                <x-ui.button type="submit" form="member-credit-request-form">
                    {{ __('Send request') }}
                </x-ui.button>
            </div>
        </x-slot:footer>
    </x-ui.modal>

    @if ($errors->has('amount') || $errors->has('message'))
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                window.dispatchEvent(new CustomEvent('member-credit-request-open'));
            });
        </script>
    @endif
@endif