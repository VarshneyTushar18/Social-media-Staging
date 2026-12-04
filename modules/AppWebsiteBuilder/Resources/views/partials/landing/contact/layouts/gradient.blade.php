@if ($isSplitColumn)
    <div class="lp-home-cta-split lp-contact-gradient-panel relative w-full min-h-[17rem] overflow-hidden rounded-3xl shadow-xl">
        @if ($contactImage !== '')
            <img
                src="{{ $contactImage }}"
                alt=""
                class="lp-home-cta-split__photo absolute inset-0 h-full w-full object-cover object-center"
                loading="lazy"
                decoding="async"
                referrerpolicy="no-referrer"
                onerror="this.remove()"
            />
        @endif
        <div @class([
            'lp-brand-gradient-fill absolute inset-0',
            'opacity-[0.42]' => $contactImage !== '',
        ]) aria-hidden="true"></div>
        <div class="lp-home-cta-split__scrim absolute inset-0" aria-hidden="true"></div>
        <div class="relative flex min-h-[17rem] flex-col justify-center gap-5 px-6 py-10 text-left text-white sm:px-8 sm:py-11">
            <h2 class="text-xl font-bold leading-snug sm:text-2xl">{{ $contactHeadline }}</h2>
            <p class="lp-contact-lead max-w-md text-sm leading-relaxed text-white/95 sm:text-base">{{ $contactBody }}</p>
            <a
                href="{{ $contactCtaHref }}"
                @if($previewEmbed ?? false) wire:navigate @endif
                class="lp-cta inline-flex w-fit max-w-full shrink-0 items-center justify-center rounded-full px-6 py-3 text-sm font-semibold shadow-sm"
            >
                {{ __('Contact us') }}
            </a>
        </div>
    </div>
@else
    <div class="lp-contact-gradient-panel relative mx-auto max-w-5xl overflow-hidden rounded-3xl shadow-xl">
        <div class="lp-brand-gradient-fill absolute inset-0" aria-hidden="true"></div>
        @if ($contactImage !== '')
            <img src="{{ $contactImage }}" alt="" class="absolute inset-0 h-full w-full object-cover object-top opacity-20" loading="lazy" decoding="async" referrerpolicy="no-referrer" onerror="this.remove()" />
        @endif
        <div
            class="absolute inset-0"
            style="background: linear-gradient(to top, color-mix(in srgb, var(--lp-brand-secondary) 88%, #000), transparent 62%);"
            aria-hidden="true"
        ></div>
        <div class="relative space-y-6 px-6 py-12 text-center sm:px-12 sm:py-14">
            <h2 class="text-2xl font-bold sm:text-3xl">{{ $contactHeadline }}</h2>
            <p class="lp-contact-lead mx-auto max-w-2xl text-sm leading-relaxed sm:text-base">{{ $contactBody }}</p>
            <div class="lp-cq-contact-actions flex flex-col gap-3">
                @if (filled(data_get($contact, 'email_placeholder')))
                    <span class="lp-contact-chip inline-flex items-center justify-center gap-2 rounded-xl px-4 py-3 text-sm backdrop-blur-sm">
                        <i class="fa-solid fa-envelope"></i>
                        {{ data_get($contact, 'email_placeholder') }}
                    </span>
                @endif
                @if (filled(data_get($contact, 'phone_placeholder')))
                    <span class="lp-contact-chip inline-flex items-center justify-center gap-2 rounded-xl px-4 py-3 text-sm backdrop-blur-sm">
                        <i class="fa-solid fa-phone"></i>
                        {{ data_get($contact, 'phone_placeholder') }}
                    </span>
                @endif
            </div>
        </div>
    </div>
@endif