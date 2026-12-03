@php
    $ctaStyle = (string) ($layout['services_cta'] ?? 'banner');
    $sectionLayout = (string) ($sectionLayout ?? 'standalone');
    $isSplitColumn = $sectionLayout === 'split-column' || $ctaStyle === 'split';
    $isCentered = $ctaStyle === 'centered' && ! $isSplitColumn;
    $headline = trim((string) ($headline ?? ''));
    $body = trim((string) ($body ?? ''));
    if ($headline === '') {
        $headline = __('Ready to get started?');
    }
    if ($body === '') {
        $body = __('Tell us what you need — we will recommend the right fit.');
    }
@endphp

@if (! $isSplitColumn)
<section @class([
    'lp-brand-band scroll-mt-16 border-b px-4 py-12 text-white sm:px-6 sm:py-14',
    'text-center' => $isCentered,
])>
    <div @class([
        'mx-auto max-w-2xl space-y-4',
        'max-w-3xl' => $isCentered,
    ])>
@else
<div class="lp-services-cta-split lp-contact-gradient-panel relative min-h-[17rem] w-full overflow-hidden rounded-3xl shadow-xl">
    <div class="lp-brand-gradient-fill absolute inset-0" aria-hidden="true"></div>
    <div
        class="absolute inset-0 opacity-90"
        style="background: linear-gradient(145deg, color-mix(in srgb, var(--lp-brand-secondary) 92%, #0f172a), color-mix(in srgb, var(--lp-brand) 35%, #0f172a));"
        aria-hidden="true"
    ></div>
    <div class="relative flex min-h-[17rem] flex-col justify-center gap-5 px-6 py-10 text-left text-white sm:px-8 sm:py-11 lg:min-h-0">
@endif
        <h2 class="text-xl font-bold leading-snug sm:text-2xl">{{ $headline }}</h2>
        <p @class([
            'text-sm text-white/80 sm:text-base',
            'max-w-md' => $isSplitColumn,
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
@if (! $isSplitColumn)
    </div>
</section>
@else
    </div>
</div>
@endif