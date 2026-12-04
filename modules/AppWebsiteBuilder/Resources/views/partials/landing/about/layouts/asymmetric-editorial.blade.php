<div class="lp-about-asymmetric px-4 py-12 sm:px-6 sm:py-16">
    <div class="lp-about-asymmetric-grid mx-auto max-w-6xl min-w-0">
        <div class="lp-about-asymmetric-copy space-y-5 sm:space-y-6">
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-slate-500">{{ __('About') }}</p>
            <h2 class="lp-about-asymmetric-headline text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl lg:text-[2.5rem] lg:leading-tight">
                {{ data_get($about, 'headline', __('About us')) }}
            </h2>
            <p class="max-w-xl text-base leading-relaxed text-slate-600 sm:text-lg whitespace-pre-line">
                {{ data_get($about, 'body', '') }}
            </p>
            @if ($showAboutPageLink && $aboutPageHref !== '')
                <span class="block pt-1">
                    <a
                        href="{{ $aboutPageHref }}"
                        @if($previewEmbed ?? false) wire:navigate @endif
                        class="lp-cta inline-flex px-6 py-3 text-sm font-semibold shadow-lg"
                    >
                        {{ __('About us') }}
                    </a>
                </span>
            @endif
        </div>
        @if (filled(data_get($about, 'image_url')))
            <div class="lp-about-asymmetric-media min-w-0">
                <img
                    src="{{ data_get($about, 'image_url') }}"
                    alt="{{ data_get($about, 'image_alt', $siteName) }}"
                    class="lp-about-asymmetric-img aspect-[5/6] w-full rounded-2xl object-cover shadow-xl sm:aspect-[4/5]"
                    style="{{ $aboutImgStyle }}"
                    loading="lazy"
                    referrerpolicy="no-referrer"
                    decoding="async"
                    onerror="this.onerror=null;this.src=@js($imageFallbacks['about'] ?? '');"
                />
            </div>
        @else
            <div class="lp-about-asymmetric-media lp-about-asymmetric-media--empty" aria-hidden="true"></div>
        @endif
    </div>
</div>