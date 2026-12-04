<div @class([
    'lp-contact-editorial mx-auto max-w-4xl px-2 sm:px-0',
    'w-full max-w-none' => $isSplitColumn,
])>
    <p class="text-xs font-bold uppercase tracking-[0.2em] text-slate-500">{{ __('Contact') }}</p>
    <h2 class="mt-3 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">{{ $contactHeadline }}</h2>
    <p class="mt-4 max-w-2xl text-base leading-relaxed text-slate-600">{{ $contactBody }}</p>
    <div class="lp-contact-editorial-groups mt-8 grid gap-6 sm:grid-cols-2">
        @if (filled(data_get($contact, 'email_placeholder')))
            <div class="min-w-0 border-l-4 pl-4" style="border-color: var(--lp-brand, {{ $brand }});">
                <p class="text-xs font-semibold uppercase tracking-widest text-slate-500">{{ __('Email') }}</p>
                <p class="mt-1 text-sm font-medium text-slate-900">{{ data_get($contact, 'email_placeholder') }}</p>
            </div>
        @endif
        @if (filled(data_get($contact, 'phone_placeholder')))
            <div class="min-w-0 border-l-4 pl-4" style="border-color: var(--lp-brand, {{ $brand }});">
                <p class="text-xs font-semibold uppercase tracking-widest text-slate-500">{{ __('Phone') }}</p>
                <p class="mt-1 text-sm font-medium text-slate-900">{{ data_get($contact, 'phone_placeholder') }}</p>
            </div>
        @endif
    </div>
    @if ($contactImage !== '')
        <img
            src="{{ $contactImage }}"
            alt=""
            class="mt-8 aspect-[21/9] w-full rounded-2xl object-cover"
            loading="lazy"
            decoding="async"
            referrerpolicy="no-referrer"
            onerror="this.remove()"
        />
    @endif
    <div class="mt-8">
        <a
            href="{{ $contactCtaHref }}"
            @if($previewEmbed ?? false) wire:navigate @endif
            class="lp-cta inline-flex px-7 py-3 text-sm font-semibold shadow-lg"
        >
            {{ __('Contact us') }}
        </a>
    </div>
</div>