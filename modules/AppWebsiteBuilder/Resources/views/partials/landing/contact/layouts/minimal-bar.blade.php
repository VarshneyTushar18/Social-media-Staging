<div @class([
    'lp-brand-band mx-auto max-w-5xl rounded-2xl px-6 py-10 text-center text-white sm:px-12',
    'w-full max-w-none text-left' => $isSplitColumn,
])>
    <h2 class="text-xl font-bold sm:text-2xl">{{ $contactHeadline }}</h2>
    <p class="mx-auto mt-2 max-w-xl text-sm text-white/75">{{ $contactBody }}</p>
    <div class="mt-6 flex flex-wrap justify-center gap-4 text-sm text-white/90">
        @if (filled(data_get($contact, 'email_placeholder')))
            <span><i class="fa-solid fa-envelope mr-2"></i>{{ data_get($contact, 'email_placeholder') }}</span>
        @endif
        @if (filled(data_get($contact, 'phone_placeholder')))
            <span><i class="fa-solid fa-phone mr-2"></i>{{ data_get($contact, 'phone_placeholder') }}</span>
        @endif
    </div>
    @if ($isSplitColumn)
        <a
            href="{{ $contactCtaHref }}"
            @if($previewEmbed ?? false) wire:navigate @endif
            class="lp-cta mt-6 inline-flex px-6 py-3 text-sm font-semibold shadow-lg"
        >
            {{ __('Contact us') }}
        </a>
    @endif
</div>