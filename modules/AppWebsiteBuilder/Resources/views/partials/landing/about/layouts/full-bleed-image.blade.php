@php
    $hasAboutImage = filled(data_get($about, 'image_url'));
@endphp

<div class="lp-about-fullbleed px-0 sm:px-0">
  @if ($hasAboutImage)
        <div class="lp-about-fullbleed-media relative mx-auto max-w-6xl overflow-hidden px-4 sm:px-6">
            <img
                src="{{ data_get($about, 'image_url') }}"
                alt="{{ data_get($about, 'image_alt', $siteName) }}"
                class="lp-about-fullbleed-img aspect-[16/9] w-full rounded-2xl object-cover sm:aspect-[21/9] sm:rounded-3xl"
                style="{{ $aboutImgStyle }}"
                loading="lazy"
                referrerpolicy="no-referrer"
                decoding="async"
                onerror="this.onerror=null;this.src=@js($imageFallbacks['about'] ?? '');"
            />
            <div class="lp-about-fullbleed-scrim pointer-events-none absolute inset-0 rounded-2xl sm:rounded-3xl" aria-hidden="true"></div>
            <div class="lp-about-fullbleed-overlay relative z-[1] -mt-20 px-2 pb-10 sm:-mt-24 sm:px-8 sm:pb-14 lg:-mt-28">
                <div class="lp-about-fullbleed-panel lp-brand-card mx-auto max-w-3xl rounded-2xl border border-slate-200/80 bg-white/95 p-6 shadow-xl backdrop-blur-sm sm:p-8">
                    <p class="text-xs font-bold uppercase tracking-widest text-slate-500">{{ __('About') }}</p>
                    <h2 class="mt-2 text-2xl font-bold text-slate-900 sm:text-3xl">{{ data_get($about, 'headline', __('About us')) }}</h2>
                    <p class="mt-4 text-sm leading-relaxed text-slate-600 sm:text-base whitespace-pre-line">{{ data_get($about, 'body', '') }}</p>
                    @if ($showAboutPageLink && $aboutPageHref !== '')
                        <div class="mt-4">
                            <a
                                href="{{ $aboutPageHref }}"
                                @if($previewEmbed ?? false) wire:navigate @endif
                                class="lp-cta inline-flex px-6 py-3 text-sm font-semibold shadow-lg"
                            >
                                {{ __('About us') }}
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @else
        <div class="px-4 py-12 sm:px-6 sm:py-16">
            <div class="lp-brand-section mx-auto max-w-3xl space-y-4 rounded-2xl border border-slate-200 bg-white px-6 py-8 shadow-sm sm:px-8 sm:py-10">
                <p class="text-xs font-bold uppercase tracking-widest text-slate-500">{{ __('About') }}</p>
                <h2 class="text-2xl font-bold text-slate-900 sm:text-3xl">{{ data_get($about, 'headline', __('About us')) }}</h2>
                <p class="text-sm leading-relaxed text-slate-600 sm:text-base whitespace-pre-line">{{ data_get($about, 'body', '') }}</p>
                @if ($showAboutPageLink && $aboutPageHref !== '')
                    <a
                        href="{{ $aboutPageHref }}"
                        @if($previewEmbed ?? false) wire:navigate @endif
                        class="lp-cta inline-flex px-6 py-3 text-sm font-semibold shadow-lg"
                    >
                        {{ __('About us') }}
                    </a>
                @endif
            </div>
        </div>
    @endif
</div>