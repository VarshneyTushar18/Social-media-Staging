<div @class([
    'lp-grid-2 grid gap-8 px-4 py-12 sm:px-6 sm:py-16 lg:gap-12',
    'max-w-5xl mx-auto' => true,
])>
    @if ($imageFirst && filled(data_get($about, 'image_url')))
        <img src="{{ data_get($about, 'image_url') }}" alt="{{ data_get($about, 'image_alt', $siteName) }}" class="aspect-[4/3] w-full rounded-2xl shadow-lg {{ $aboutImgObjectClass }}" style="{{ $aboutImgStyle }}" loading="lazy" referrerpolicy="no-referrer" decoding="async" onerror="this.onerror=null;this.src=@js($imageFallbacks['about'] ?? '');" />
    @endif
    <div class="space-y-4">
        <p class="text-xs font-bold uppercase tracking-widest text-slate-500">{{ __('About') }}</p>
        <h2 class="text-2xl font-bold text-slate-900 sm:text-3xl">{{ data_get($about, 'headline', __('About us')) }}</h2>
        <p class="text-sm leading-relaxed text-slate-600 sm:text-base whitespace-pre-line">{{ data_get($about, 'body', '') }}</p>
        @if ($showAboutPageLink && $aboutPageHref !== '')
            <div class="pt-2">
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
    @if (! $imageFirst && filled(data_get($about, 'image_url')))
        <img src="{{ data_get($about, 'image_url') }}" alt="{{ data_get($about, 'image_alt', $siteName) }}" class="aspect-[4/3] w-full rounded-2xl shadow-lg {{ $aboutImgObjectClass }}" style="{{ $aboutImgStyle }}" loading="lazy" referrerpolicy="no-referrer" decoding="async" onerror="this.onerror=null;this.src=@js($imageFallbacks['about'] ?? '');" />
    @endif
</div>