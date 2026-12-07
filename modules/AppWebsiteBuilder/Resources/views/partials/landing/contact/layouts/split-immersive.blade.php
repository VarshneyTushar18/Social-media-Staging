<div @class([
    'lp-contact-split-immersive lp-cq-split mx-auto max-w-6xl overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl',
    'w-full max-w-none' => $isSplitColumn,
])>
    <div class="lp-contact-split-immersive-visual relative min-h-[14rem] lp-brand-band text-white sm:min-h-[18rem]">
        @if ($contactImage !== '')
            <img
                src="{{ $contactImage }}"
                alt=""
                class="absolute inset-0 h-full w-full object-cover"
                loading="lazy"
                decoding="async"
                referrerpolicy="no-referrer"
                onerror="this.remove()"
            />
            <div class="lp-contact-immersive-scrim absolute inset-0 bg-slate-950/45" aria-hidden="true"></div>
        @endif
        <div class="relative flex h-full flex-col justify-end p-6 sm:p-8">
            <p class="text-xs font-semibold uppercase tracking-widest text-white/80">{{ __('Contact') }}</p>
            <h2 class="mt-2 text-2xl font-bold sm:text-3xl">{{ $contactHeadline }}</h2>
        </div>
    </div>
    <div class="lp-contact-split-immersive-details space-y-5 p-6 sm:p-8">
        <p class="text-sm leading-relaxed text-slate-600 sm:text-base">{{ $contactBody }}</p>
        <div class="space-y-4">
            @if (filled(data_get($contact, 'email_placeholder')))
                <p class="flex items-start gap-3 text-sm text-slate-800">
                    <i class="fa-solid fa-envelope mt-0.5 shrink-0 text-[color:var(--lp-brand,var(--lp-accent,#5b4dff))]"></i>
                    <span>{{ data_get($contact, 'email_placeholder') }}</span>
                </p>
            @endif
            @if (filled(data_get($contact, 'phone_placeholder')))
                <p class="flex items-start gap-3 text-sm text-slate-800">
                    <i class="fa-solid fa-phone mt-0.5 shrink-0 text-[color:var(--lp-brand,var(--lp-accent,#5b4dff))]"></i>
                    <span>{{ data_get($contact, 'phone_placeholder') }}</span>
                </p>
            @endif
        </div>
        <a
            href="{{ $contactCtaHref }}"
            @if($previewEmbed ?? false) wire:navigate @endif
            class="lp-cta inline-flex px-6 py-3 text-sm font-semibold shadow-lg"
        >
            {{ __('Contact us') }}
        </a>
    </div>
</div>