@php
    use Modules\AppWebsiteBuilder\Support\WebsiteCompositionRender;

    $useStandardNav = (bool) ($useStandardNav ?? ($useBrandNav ?? false));
    $promptNavLayout = (bool) ($isPromptSite ?? false) && ! $useStandardNav;

    $navStyleRaw = $promptNavLayout
        ? WebsiteCompositionRender::effectiveNavLayout(is_array($layout ?? null) ? $layout : [])
        : (string) ($layout['nav'] ?? 'light');

    $structuralNavLayouts = ['centered-logo', 'editorial-asymmetric', 'cta-forward', 'overlay-hero'];

    if ($useStandardNav) {
        $navStructure = 'classic';
        $navThemeStyle = 'light';
    } elseif (in_array($navStyleRaw, $structuralNavLayouts, true)) {
        $navStructure = $navStyleRaw;
        $navThemeStyle = 'light';
    } else {
        $navStructure = 'classic';
        $navThemeStyle = in_array($navStyleRaw, ['light', 'dark', 'minimal'], true) ? $navStyleRaw : 'light';
    }

    $headerButtonCta = \Modules\AppWebsiteBuilder\Support\WebsiteLandingHeaderCopy::shortNavCta(
        trim((string) ($navCta ?? $heroCta ?? '')),
    );
    $hasSiteLogo = trim((string) ($siteLogoUrl ?? '')) !== '';
    $navIsDark = $navThemeStyle === 'dark';
    $navIsMinimal = $navThemeStyle === 'minimal';
    $navContrastLight = $navIsDark && ! $useStandardNav;
    $navShowOverlayChrome = $navStructure === 'overlay-hero' && (bool) ($showHero ?? false);
    if ($navShowOverlayChrome) {
        $navContrastLight = true;
    }
@endphp

@include('appwebsitebuilder::partials.landing.nav.layouts.'.$navStructure)