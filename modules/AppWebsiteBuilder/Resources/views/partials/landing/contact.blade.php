@php
    if (is_array($structuredSection ?? null) && (
        ($structuredSection['headline'] ?? '') !== ''
        || ($structuredSection['body'] ?? '') !== ''
        || trim((string) ($structuredSection['image_url'] ?? '')) !== ''
    )) {
        $contact = array_replace(is_array($contact ?? null) ? $contact : [], $structuredSection);
    }
    $contactStyle = (string) ($layout['contact'] ?? 'gradient');
    $contactHeadline = (string) data_get($contact, 'headline', '');
    $contactBody = (string) data_get($contact, 'body', '');
    $contactImage = (string) data_get($contact, 'image_url', '');
    $sectionLayout = (string) ($sectionLayout ?? 'standalone');
    $isSplitColumn = $sectionLayout === 'split-column';

    if ($contactHeadline === '') {
        $contactHeadline = __('Get in touch');
    }

    if ($contactBody === '') {
        $contactBody = __('We would love to hear from you. Reach out anytime.');
    }

    $contactCtaHref = $contactPageHref ?? '#contact';
@endphp

@if (! $isSplitColumn)
<section id="contact" @class([
    'scroll-mt-16 border-y px-4 py-12 sm:px-6 sm:py-16',
    'lp-contact-section' => ($sectionBackgroundClasses ?? '') === '',
    $sectionBackgroundClasses ?? '',
])>
@endif
    @if ($contactStyle === 'light-split')
        <div @class([
            'lp-contact-light-split mx-auto max-w-5xl rounded-3xl border border-slate-200 bg-white p-6 shadow-lg sm:p-8',
            'lp-contact-split-card w-full max-w-none' => $isSplitColumn,
            'lp-grid-2 grid gap-6' => $contactImage !== '',
            'lp-cq-split space-y-6' => $contactImage === '',
        ])>
            <div class="min-w-0 space-y-4">
                <h2 class="text-2xl font-bold text-slate-900 sm:text-3xl">{{ $contactHeadline }}</h2>
                <p class="text-sm leading-relaxed text-slate-600 sm:text-base">{{ $contactBody }}</p>
                <div class="min-w-0 space-y-3">
                    @if (filled(data_get($contact, 'email_placeholder')))
                        <div class="lp-contact-card flex items-start gap-3 rounded-xl border border-slate-200 px-4 py-3 text-sm text-slate-700">
                            <i class="fa-solid fa-envelope mt-0.5 shrink-0 text-[color:var(--lp-brand,var(--lp-accent,#5b4dff))]"></i>
                            {{ data_get($contact, 'email_placeholder') }}
                        </div>
                    @endif
                    @if (filled(data_get($contact, 'phone_placeholder')))
                        <div class="lp-contact-card flex items-start gap-3 rounded-xl border border-slate-200 px-4 py-3 text-sm text-slate-700">
                            <i class="fa-solid fa-phone mt-0.5 shrink-0 text-[color:var(--lp-brand,var(--lp-accent,#5b4dff))]"></i>
                            {{ data_get($contact, 'phone_placeholder') }}
                        </div>
                    @endif
                </div>
            </div>
            @if ($contactImage !== '')
                <img
                    src="{{ $contactImage }}"
                    alt=""
                    class="aspect-[4/3] w-full rounded-2xl object-cover object-center shadow-md"
                    loading="lazy"
                    referrerpolicy="no-referrer"
                    decoding="async"
                    onerror="this.remove()"
                />
            @endif
        </div>
    @elseif ($contactStyle === 'minimal-bar')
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
    @elseif ($isSplitColumn)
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
@if (! $isSplitColumn)
</section>
@endif