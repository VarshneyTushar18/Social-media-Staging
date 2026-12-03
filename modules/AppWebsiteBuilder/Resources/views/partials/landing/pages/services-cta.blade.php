@php
    $ctaStyle = (string) ($layout['services_cta'] ?? 'banner');
    $sectionLayout = (string) ($sectionLayout ?? 'standalone');
    $ctaImage = trim((string) data_get($structuredSection ?? [], 'image_url', ''));
    if ($ctaStyle === 'split-image' && $ctaImage === '') {
        $ctaStyle = 'split';
    }
    $isSplitImage = $ctaStyle === 'split-image' && $ctaImage !== '';
    $isSplitColumn = $sectionLayout === 'split-column' || $ctaStyle === 'split' || $isSplitImage;
    $isCentered = $ctaStyle === 'centered' && ! $isSplitColumn;
    $headline = trim((string) ($headline ?? data_get($structuredSection ?? [], 'headline', '')));
    $body = trim((string) ($body ?? data_get($structuredSection ?? [], 'body', '')));
    if ($headline === '') {
        $headline = __('Ready to get started?');
    }
    if ($body === '') {
        $body = __('Tell us what you need — we will recommend the right fit.');
    }
@endphp

@if ($isSplitImage)
    <section class="scroll-mt-16 border-b px-4 py-12 sm:px-6 sm:py-14">
        <div class="lp-services-cta-split-image lp-brand-card mx-auto max-w-5xl overflow-hidden border border-slate-200 bg-white shadow-xl">
            <div class="flex min-h-[14rem] flex-col justify-center gap-4 px-6 py-10 text-slate-900 sm:px-10 sm:py-12">
                <h2 class="text-xl font-bold leading-snug sm:text-2xl">{{ $headline }}</h2>
                <p class="max-w-md text-sm leading-relaxed text-slate-600 sm:text-base">{{ $body }}</p>
                @if (! empty($contactPageHref))
                    <a
                        href="{{ $contactPageHref }}"
                        @if($previewEmbed ?? false) wire:navigate @endif
                        class="lp-cta inline-flex w-fit max-w-full items-center justify-center rounded-full px-6 py-3 text-sm font-semibold shadow-sm"
                    >
                        {{ __('Contact us') }}
                    </a>
                @endif
            </div>
            <div class="relative min-h-[14rem] bg-slate-100">
                <img
                    src="{{ $ctaImage }}"
                    alt=""
                    class="absolute inset-0 h-full w-full object-cover"
                    loading="lazy"
                    decoding="async"
                    onerror="this.parentElement.classList.add('hidden')"
                />
            </div>
        </div>
    </section>
@elseif (! $isSplitColumn)
<section @class([
    'lp-brand-band scroll-mt-16 border-b px-4 py-12 text-white sm:px-6 sm:py-14',
    'text-center' => $isCentered,
])>
    <div @class([
        'mx-auto max-w-2xl space-y-4',
        'max-w-3xl' => $isCentered,
    ])>
        <h2 class="text-xl font-bold leading-snug sm:text-2xl">{{ $headline }}</h2>
        <p @class([
            'text-sm text-white/80 sm:text-base',
            'mx-auto max-w-xl' => $isCentered,
        ])>{{ $body }}</p>
        @if (! empty($contactPageHref))
            <a
                href="{{ $contactPageHref }}"
                @if($previewEmbed ?? false) wire:navigate @endif
                @class([
                    'lp-cta inline-flex w-fit max-w-full shrink-0 items-center justify-center rounded-full px-6 py-3 text-sm font-semibold shadow-sm',
                    'mx-auto' => $isCentered,
                ])
            >
                {{ __('Contact us') }}
            </a>
        @endif
    </div>
</section>
@else
<div class="lp-services-cta-split lp-contact-gradient-panel relative min-h-[17rem] w-full overflow-hidden rounded-3xl shadow-xl">
    <div class="lp-brand-gradient-fill absolute inset-0" aria-hidden="true"></div>
    <div
        class="absolute inset-0 opacity-90"
        style="background: linear-gradient(145deg, color-mix(in srgb, var(--lp-brand-secondary) 92%, #0f172a), color-mix(in srgb, var(--lp-brand) 35%, #0f172a));"
        aria-hidden="true"
    ></div>
    <div class="relative flex min-h-[17rem] flex-col justify-center gap-5 px-6 py-10 text-left text-white sm:px-8 sm:py-11 lg:min-h-0">
        <h2 class="text-xl font-bold leading-snug sm:text-2xl">{{ $headline }}</h2>
        <p class="max-w-md text-sm text-white/80 sm:text-base">{{ $body }}</p>
        @if (! empty($contactPageHref))
            <a
                href="{{ $contactPageHref }}"
                @if($previewEmbed ?? false) wire:navigate @endif
                class="lp-cta inline-flex w-fit max-w-full shrink-0 items-center justify-center rounded-full px-6 py-3 text-sm font-semibold shadow-sm"
            >
                {{ __('Contact us') }}
            </a>
        @endif
    </div>
</div>
@endif