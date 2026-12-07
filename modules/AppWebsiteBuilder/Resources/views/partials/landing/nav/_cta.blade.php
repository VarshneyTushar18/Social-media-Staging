<a
    href="{{ $navCtaHref ?? '#contact' }}"
    @if($previewEmbed ?? false) wire:navigate @endif
    @class(array_merge(
        [
            'lp-cta lp-btn-primary shrink-0 items-center justify-center whitespace-nowrap text-center font-semibold leading-snug shadow-sm',
        ],
        $ctaClassList ?? [
            'lp-nav-desktop-cta inline-flex rounded-full px-3.5 py-2 text-xs sm:px-4 sm:text-sm',
        ]
    ))
    title="{{ $headerButtonCta }}"
    @if (! empty($ctaCloseMobile))
        x-on:click="mobileNav = false"
    @endif
>
    {{ $headerButtonCta }}
</a>