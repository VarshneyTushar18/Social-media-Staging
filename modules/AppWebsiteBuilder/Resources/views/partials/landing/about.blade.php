@php
    use Modules\AppWebsiteBuilder\Support\WebsiteCompositionRender;
    use Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan;

    if (is_array($structuredSection ?? null) && (
        ($structuredSection['headline'] ?? '') !== ''
        || trim((string) ($structuredSection['image_url'] ?? '')) !== ''
    )) {
        $about = array_replace(is_array($about ?? null) ? $about : [], $structuredSection);
    }
    $promptAboutLayout = (bool) ($isPromptSite ?? false);
    $aboutStyle = $promptAboutLayout
        ? WebsiteCompositionRender::effectiveAboutLayout(is_array($layout ?? null) ? $layout : [])
        : (string) ($layout['about'] ?? 'split');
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
        WebsiteWizardPagePlan::PAGE_ABOUT,
        \Modules\AppWebsiteBuilder\Support\WebsiteMultiPage::activeSubpageSlugs($content),
        true,
    );
    $showAboutPageLink = $aboutSubpageActive
        && \Modules\AppWebsiteBuilder\Support\WebsiteMultiPage::usesMultiPage($content)
        && ($currentPage ?? WebsiteWizardPagePlan::PAGE_HOME) === WebsiteWizardPagePlan::PAGE_HOME;
    $aboutPageHref = $showAboutPageLink
        ? \Modules\AppWebsiteBuilder\Support\WebsiteMultiPage::pageHref(
            WebsiteWizardPagePlan::PAGE_ABOUT,
            $navMode ?? \Modules\AppWebsiteBuilder\Support\WebsiteMultiPage::NAV_MODE_RELATIVE,
            $site ?? null,
        )
        : '';

    $aboutLayoutPartial = match ($aboutStyle) {
        'stack' => 'stack',
        'asymmetric-editorial' => 'asymmetric-editorial',
        'full-bleed-image' => 'full-bleed-image',
        default => 'split',
    };
@endphp

<section id="about" @class([
    'scroll-mt-16 border-b',
    'lp-brand-section' => ($sectionBackgroundClasses ?? '') === '',
    'lp-about-layout-'.$aboutStyle => $promptAboutLayout,
    $sectionBackgroundClasses ?? '',
])>
    @include('appwebsitebuilder::partials.landing.about.layouts.'.$aboutLayoutPartial)
</section>