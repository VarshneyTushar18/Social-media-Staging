<div
    @class([
        'lp-nav-mobile-panel absolute inset-x-0 top-full z-40 max-h-[min(70vh,22rem)] overflow-y-auto border-t px-4 py-3 shadow-lg',
        'border-slate-200 bg-white' => ! $navContrastLight,
        'border-slate-700 bg-slate-950 text-white' => $navContrastLight,
    ])
    x-show="mobileNav"
    x-cloak
    x-on:click.outside="mobileNav = false"
>
    <div class="space-y-1">
        @foreach ($navLinks as $link)
            <a
                href="{{ $link['href'] }}"
                @if($previewEmbed ?? false) wire:navigate @endif
                @class([
                    'block rounded-lg px-3 py-2 text-sm font-medium',
                    'text-slate-700 hover:bg-slate-50' => ! $navContrastLight,
                    'text-slate-200 hover:bg-white/10' => $navContrastLight,
                ])
                x-on:click="mobileNav = false"
            >
                {{ $link['label'] }}
            </a>
        @endforeach
        <a
            href="{{ $navCtaHref ?? '#contact' }}"
            @if($previewEmbed ?? false) wire:navigate @endif
            class="lp-cta lp-btn-primary mt-2 block w-full rounded-lg px-4 py-3 text-center text-sm font-semibold leading-snug"
            x-on:click="mobileNav = false"
        >
            {{ $headerButtonCta }}
        </a>
    </div>
</div>

<div
    class="lp-nav-mobile-backdrop absolute inset-x-0 top-full z-[35] h-[200vh]"
    x-show="mobileNav"
    x-cloak
    x-on:click="mobileNav = false"
    aria-hidden="true"
></div>