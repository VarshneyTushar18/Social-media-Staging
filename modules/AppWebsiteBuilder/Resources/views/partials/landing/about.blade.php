@php
    if (is_array($structuredSection ?? null) && (
        ($structuredSection['headline'] ?? '') !== ''
        || trim((string) ($structuredSection['image_url'] ?? '')) !== ''
    )) {
        $about = array_replace(is_array($about ?? null) ? $about : [], $structuredSection);
    }
    $aboutStyle = (string) ($layout['about'] ?? 'split');
    $imageFirst = $aboutStyle === 'split-reverse';
    $aboutImageFit = \Modules\AppWebsiteBuilder\Support\WebsiteContentForm::normalizeImageFit(
        (string) data_get($about, 'image_fit', 'contain'),
    );
    $aboutImageObjectPosition = \Modules\AppWebsiteBuilder\Support\WebsiteContentForm::imageFocalToObjectPosition(
        (string) data_get($about, 'image_focal', 'center'),
    );
    $aboutImgStyle = 'object-fit: '.$aboutImageFit.'; object-position: '.$aboutImageObjectPosition.';';
    $aboutImgObjectClass = $aboutImageFit === 'contain' ? 'bg-slate-200' : '';
    $aboutSubpageActive = in_array(
        \Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan::PAGE_ABOUT,
        \Modules\AppWebsiteBuilder\Support\WebsiteMultiPage::activeSubpageSlugs($content),
        true,
    );
    $showAboutPageLink = $aboutSubpageActive
        && \Modules\AppWebsiteBuilder\Support\WebsiteMultiPage::usesMultiPage($content)
        && ($currentPage ?? \Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan::PAGE_HOME)
            === \Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan::PAGE_HOME;
    $aboutPageHref = $showAboutPageLink
        ? \Modules\AppWebsiteBuilder\Support\WebsiteMultiPage::pageHref(
            \Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan::PAGE_ABOUT,
            $navMode ?? \Modules\AppWebsiteBuilder\Support\WebsiteMultiPage::NAV_MODE_RELATIVE,
            $site ?? null,
        )
        : '';
@endphp

<section id="about" @class([
    'scroll-mt-16 border-b',
    'lp-brand-section' => ($sectionBackgroundClasses ?? '') === '',
    $sectionBackgroundClasses ?? '',
])>
    @if ($aboutStyle === 'stack')
        <div class="px-4 py-12 sm:px-6 sm:py-16">
            @if (filled(data_get($about, 'image_url')))
                <img src="{{ data_get($about, 'image_url') }}" alt="{{ data_get($about, 'image_alt', $siteName) }}" class="mx-auto mb-8 aspect-[21/9] max-w-5xl w-full rounded-2xl shadow-lg {{ $aboutImgObjectClass }}" style="{{ $aboutImgStyle }}" loading="lazy" referrerpolicy="no-referrer" decoding="async" onerror="this.onerror=null;this.src=@js($imageFallbacks['about'] ?? '');" />
            @endif
            <div class="mx-auto max-w-3xl space-y-4 text-center">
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
        </div>
    @else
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
    @endif
</section>