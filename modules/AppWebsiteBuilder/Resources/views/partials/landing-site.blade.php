@php
    $embedCardMode = (bool) ($embedCardMode ?? false);
    $brand = (string) data_get($content, 'brand_primary', '#5b4dff');
    $siteName = \Modules\AppWebsiteBuilder\Support\WebsiteLandingHeaderCopy::shortSiteName(
        (string) data_get($content, 'site_name', $site->name),
    );
    $tagline = (string) data_get($content, 'tagline', '');
    $heroBackgroundImage = (string) data_get($content, 'hero_image_url', '');
    $heroBgFit = \Modules\AppWebsiteBuilder\Support\WebsiteContentForm::normalizeImageFit(
        (string) data_get($content, 'hero_image_fit', 'cover'),
    );
    $heroBgObjectPosition = \Modules\AppWebsiteBuilder\Support\WebsiteContentForm::imageFocalToObjectPosition(
        (string) data_get($content, 'hero_image_focal', 'center'),
    );
    $currentPage = \Modules\AppWebsiteBuilder\Support\WebsiteMultiPage::normalizeCurrentPage($currentPage ?? null, $content);
    $navMode = (string) ($navMode ?? \Modules\AppWebsiteBuilder\Support\WebsiteMultiPage::NAV_MODE_RELATIVE);
    $previewEmbed = $navMode === \Modules\AppWebsiteBuilder\Support\WebsiteMultiPage::NAV_MODE_PREVIEW_EMBED;

    if ($currentPage === \Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan::PAGE_HOME) {
        $content = \Modules\AppWebsiteBuilder\Support\WebsiteMultiPage::mergeSubpageSectionsOntoHome($content);
    }

    $sections = (array) data_get($content, 'sections', []);

    $hero = collect($sections)->first(fn ($s) => strtolower((string) data_get($s, 'type')) === 'hero') ?? [];
    $heroFeatureImage = '';
    if ($heroBackgroundImage === '') {
        $heroFeatureImage = trim((string) data_get($hero, 'image_url', ''));
        if ($heroFeatureImage !== ''
            && \Modules\AppWebsiteBuilder\Support\WebsiteLandingAssets::isSamePhoto($heroFeatureImage, $heroBackgroundImage)) {
            $heroFeatureImage = '';
        }
    }
    $heroImage = $heroBackgroundImage;

    $sectionVars = \Modules\AppWebsiteBuilder\Support\WebsiteMultiPage::hydrateSectionVariables($content, $currentPage);
    $about = $sectionVars['about'];
    $services = $sectionVars['services'];
    $highlights = $sectionVars['highlights'];
    $faq = $sectionVars['faq'];
    $contact = $sectionVars['contact'];
    $blog = $sectionVars['blog'];
    $footer = collect($sections)->first(fn ($s) => strtolower((string) data_get($s, 'type')) === 'footer') ?? [];
    $footerTagline = trim((string) data_get($footer, 'tagline', ''));
    if ($footerTagline === '') {
        $footerTagline = $tagline;
    }
    $footerExploreHeading = trim((string) data_get($footer, 'explore_heading', ''));
    if ($footerExploreHeading === '') {
        $footerExploreHeading = __('Explore');
    }
    $footerExploreSubheading = trim((string) data_get($footer, 'explore_subheading', ''));
    $footerConnectHeading = trim((string) data_get($footer, 'connect_heading', ''));
    if ($footerConnectHeading === '') {
        $footerConnectHeading = __('Connect');
    }
    $footerFacebookUrl = trim((string) data_get($footer, 'facebook_url', ''));
    $footerInstagramUrl = trim((string) data_get($footer, 'instagram_url', ''));
    $footerLinkedinUrl = trim((string) data_get($footer, 'linkedin_url', ''));
    $footerCopyrightText = \Modules\AppWebsiteBuilder\Support\WebsiteContentForm::footerCopyrightTextForForm($footer, $siteName);

    $imageFallbacks = \Modules\AppWebsiteBuilder\Support\WebsiteLandingAssets::landingImageFallbacks(
        $content,
        (string) data_get($content, 'site_type', $siteName),
    );
    $heroCta = \Modules\AppWebsiteBuilder\Support\WebsiteLandingHeaderCopy::shortHeroCta(
        (string) data_get($hero, 'cta_text', __('Get started')),
    );

    $templateIdFromContent = (string) data_get($content, 'template_id', '');
    $isPromptSite = ($content['generation_mode'] ?? '') === 'prompt'
        || (($content['source'] ?? '') === 'ai' && filled($content['user_prompt'] ?? null));

    if (is_array($content['layout_config'] ?? null)) {
        $layout = $content['layout_config'];
    } elseif (($content['source'] ?? '') === 'ai' || ($content['generation_mode'] ?? '') === 'prompt') {
        $layout = \Modules\AppWebsiteBuilder\Support\WebsiteAiLayout::resolve(
            [],
            (string) data_get($content, 'site_type', data_get($site, 'site_type', '')),
            (string) data_get($content, 'user_prompt', ''),
        );
    } elseif ($templateIdFromContent !== '') {
        $layout = \Modules\AppWebsiteBuilder\Support\WebsiteTemplateLayouts::config($templateIdFromContent);
    } else {
        $layout = [
            'template_key' => 'classic-business',
            'skin' => 'corporate',
            'nav' => 'light',
            'hero' => 'split',
            'about' => 'split',
            'services' => 'image-cards',
            'highlights' => 'icon-cards',
            'faq' => 'accordion',
            'contact' => 'gradient',
            'sections' => \Modules\AppWebsiteBuilder\Support\WebsiteAiLayout::canonicalBodySectionOrder(),
        ];
    }

    if ($templateIdFromContent !== '') {
        $layout = array_merge(
            \Modules\AppWebsiteBuilder\Support\WebsiteTemplateLayouts::config($templateIdFromContent),
            $layout,
        );
    } elseif (empty($layout['skin'] ?? null) && $isPromptSite) {
        $layout['skin'] = \Modules\AppWebsiteBuilder\Support\WebsiteAiLayout::inferSkin(
            (string) data_get($content, 'user_prompt', ''),
            (string) data_get($content, 'site_type', $site->name ?? ''),
        );
    } elseif (empty($layout['skin'] ?? null)) {
        $layout['skin'] = 'modern';
    }

    if ($isPromptSite && filled(data_get($contact, 'image_url', ''))) {
        $layout['contact'] = 'gradient';
    }

    $templateKey = (string) ($layout['template_key'] ?? $templateIdFromContent ?: 'default');
    $sectionOrder = \Modules\AppWebsiteBuilder\Support\WebsiteMultiPage::bodySectionOrderForPage($content, $currentPage);

    $showHero = \Modules\AppWebsiteBuilder\Support\WebsiteMultiPage::usesMultiPage($content)
        ? $currentPage === \Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan::PAGE_HOME
        : (bool) ($content['show_hero'] ?? true);

    $theme = is_array($content['theme'] ?? null) ? $content['theme'] : [];

    if ($isPromptSite && $theme === []) {
        $theme = \Modules\AppWebsiteBuilder\Support\WebsiteAiTheme::resolve(
            [],
            (string) data_get($content, 'user_prompt', ''),
            $brand,
        );
    }

    $brandSecondary = \Modules\AppWebsiteBuilder\Support\WebsiteLandingAssets::sanitizeHexPublic(
        (string) ($theme['brand_secondary'] ?? ''),
        '',
    );
    if ($brandSecondary === '') {
        $brandSecondary = \Modules\AppWebsiteBuilder\Support\WebsiteAiTheme::shiftHexPublic($brand);
    }

    $themeForCss = array_merge($theme, ['brand_secondary' => $brandSecondary]);
    $themeCssVars = \Modules\AppWebsiteBuilder\Support\WebsiteAiTheme::cssVariables($themeForCss, $brand);

    $useThemeClasses = $theme !== [] && ($isPromptSite || ($theme['source'] ?? '') === 'ai');
    $themeClasses = $useThemeClasses
        ? \Modules\AppWebsiteBuilder\Support\WebsiteAiTheme::bodyClasses($theme)
        : [];

    if ($themeClasses === [] && $isPromptSite) {
        $themeClasses = ['lp-theme-prompt', 'lp-surface-light'];
    }

    $promptSurface = (string) ($theme['surface'] ?? 'light');
    $promptSurfaceIsDark = $promptSurface === 'dark' || in_array('lp-surface-dark', $themeClasses, true);
    if ($isPromptSite && ! $promptSurfaceIsDark && ($layout['nav'] ?? 'light') === 'dark') {
        $layout['nav'] = 'light';
    }

    $visualSkin = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($layout['skin'] ?? 'modern')));
    if ($visualSkin === '') {
        $visualSkin = 'modern';
    }

    $landingClasses = trim(
        'lp-landing min-h-full text-slate-900 lp-tpl-'
        .str_replace(['_', '.'], '-', $templateKey)
        .' lp-skin-'.$visualSkin
        .' '.implode(' ', $themeClasses)
        .($embedCardMode ? ' lp-embed-card' : '')
    );
    if (! in_array('lp-surface-dark', $themeClasses, true) && ! in_array('lp-surface-warm', $themeClasses, true) && ! in_array('lp-surface-cool', $themeClasses, true)) {
        $landingClasses .= ' bg-white';
    }

    $siteLogoUrl = trim((string) data_get($content, 'site_logo_url', ''));
    $navLinks = \Modules\AppWebsiteBuilder\Support\WebsiteMultiPage::navLinksForContent($content, $navMode, $site);
    $navBrandHref = $navLinks[0]['href'] ?? 'index.html';
    $navCta = \Modules\AppWebsiteBuilder\Support\WebsiteLandingHeaderCopy::shortNavCta(
        trim((string) data_get($content, 'nav_cta_text', '')) !== ''
            ? trim((string) data_get($content, 'nav_cta_text', ''))
            : (string) data_get($hero, 'cta_text', __('Get started')),
    );
    $contactPageActive = in_array(
        \Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan::PAGE_CONTACT,
        \Modules\AppWebsiteBuilder\Support\WebsiteMultiPage::activeSubpageSlugs($content),
        true,
    );
    $navCtaHref = $contactPageActive && \Modules\AppWebsiteBuilder\Support\WebsiteMultiPage::usesMultiPage($content)
        ? \Modules\AppWebsiteBuilder\Support\WebsiteMultiPage::pageHref(
            \Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan::PAGE_CONTACT,
            $navMode,
            $site,
        )
        : '#contact';

    $isSubpage = \Modules\AppWebsiteBuilder\Support\WebsiteMultiPage::usesMultiPage($content)
        && $currentPage !== \Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan::PAGE_HOME;

    $pageIntro = $isSubpage
        ? \Modules\AppWebsiteBuilder\Support\WebsiteSubpageLayout::pageIntro($currentPage, $content, $siteName)
        : [];

    $contactPageHref = $contactPageActive
        ? \Modules\AppWebsiteBuilder\Support\WebsiteMultiPage::pageHref(
            \Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan::PAGE_CONTACT,
            $navMode,
            $site,
        )
        : \Modules\AppWebsiteBuilder\Support\WebsiteMultiPage::pageHref(
            \Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan::PAGE_HOME,
            $navMode,
            $site,
        ).'#contact';

    if (
        $isSubpage
        && $currentPage === \Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan::PAGE_BLOG
        && (
            ! is_array(data_get($content, 'pages.blog.posts'))
            || data_get($content, 'pages.blog.posts') === []
        )
    ) {
        $pages = is_array($content['pages'] ?? null) ? $content['pages'] : [];
        $pages['blog'] = \Modules\AppWebsiteBuilder\Support\WebsiteBlogPageContent::buildPage($content);
        $content['pages'] = $pages;
    }

    $homeSectionVars = \Modules\AppWebsiteBuilder\Support\WebsiteMultiPage::hydrateSectionVariables(
        $content,
        \Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan::PAGE_HOME,
    );

    if ($isSubpage) {
        $subVars = \Modules\AppWebsiteBuilder\Support\WebsiteMultiPage::hydrateSectionVariables($content, $currentPage);
        $about = $subVars['about'] !== [] ? $subVars['about'] : $homeSectionVars['about'];
        $services = $subVars['services'] !== [] ? $subVars['services'] : $homeSectionVars['services'];
        $contact = $subVars['contact'] !== [] ? $subVars['contact'] : $homeSectionVars['contact'];
        $blog = $subVars['blog'];
        $highlights = $homeSectionVars['highlights'];
        $faq = $homeSectionVars['faq'];
    }

    $faqSectionIndex = array_search('faq', $sectionOrder, true);
    $contactSectionIndex = array_search('contact', $sectionOrder, true);
    $renderFaqContactSplit = ! $isSubpage
        && $currentPage === \Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan::PAGE_HOME
        && $faqSectionIndex !== false
        && $contactSectionIndex !== false
        && $faqSectionIndex < $contactSectionIndex
        && \Modules\AppWebsiteBuilder\Support\WebsiteSubpageLayout::shouldRenderSection('faq', $currentPage, $content)
        && \Modules\AppWebsiteBuilder\Support\WebsiteSubpageLayout::shouldRenderSection('contact', $currentPage, $content);

    $servicesFaqsIndex = array_search('faqs', $sectionOrder, true);
    $servicesCtaIndex = array_search('cta', $sectionOrder, true);
    $renderServicesFaqSplit = $isSubpage
        && $currentPage === \Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan::PAGE_SERVICES
        && $servicesFaqsIndex !== false
        && $servicesCtaIndex !== false
        && $servicesFaqsIndex < $servicesCtaIndex
        && \Modules\AppWebsiteBuilder\Support\WebsiteSubpageLayout::shouldRenderSection('faqs', $currentPage, $content)
        && \Modules\AppWebsiteBuilder\Support\WebsiteSubpageLayout::shouldRenderSection('cta', $currentPage, $content);
@endphp

@include('appwebsitebuilder::partials.landing.responsive-styles')
@include('appwebsitebuilder::partials.landing.template-skin-styles')
@include('appwebsitebuilder::partials.landing.brand-pattern-styles')
@if ($themeClasses !== [])
    @include('appwebsitebuilder::partials.landing.prompt-theme-styles')
@endif

<div
    class="{{ $landingClasses }}"
    style="{{ collect($themeCssVars)->map(fn ($v, $k) => $k.': '.$v)->implode('; ') }}"
    @unless ($embedCardMode)
        x-data="{ mobileNav: false }"
        x-on:keydown.escape.window="mobileNav = false"
    @endunless
>
    @include('appwebsitebuilder::partials.landing.nav', ['useStandardNav' => $isPromptSite])

    @if ($showHero)
        @include('appwebsitebuilder::partials.landing.hero')
    @endif

    @if ($isSubpage)
        @include('appwebsitebuilder::partials.landing.page-intro')
    @endif

    @foreach ($sectionOrder as $sectionKey)
        @if (
            \Modules\AppWebsiteBuilder\Support\WebsiteMultiPage::usesMultiPage($content)
            && $currentPage !== \Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan::PAGE_HOME
            && ! \Modules\AppWebsiteBuilder\Support\WebsiteSubpageLayout::shouldRenderSection($sectionKey, $currentPage, $content)
        )
            @continue
        @endif
        @if ($renderFaqContactSplit && $sectionKey === 'faq')
            @include('appwebsitebuilder::partials.landing.faq-contact-split', ['splitCta' => 'contact'])
            @continue
        @endif
        @if ($renderFaqContactSplit && $sectionKey === 'contact')
            @continue
        @endif
        @if ($renderServicesFaqSplit && $sectionKey === 'faqs')
            @include('appwebsitebuilder::partials.landing.faq-contact-split', ['splitCta' => 'services-cta'])
            @continue
        @endif
        @if ($renderServicesFaqSplit && $sectionKey === 'cta')
            @continue
        @endif
        @php
            $sectionPartial = \Modules\AppWebsiteBuilder\Support\WebsitePageSectionBlueprint::partialView($sectionKey);
        @endphp
        @if ($sectionPartial !== null)
            @include($sectionPartial)
        @endif
    @endforeach

    <footer class="lp-brand-footer border-t px-4 py-10 text-white sm:px-6">
        <div class="mx-auto max-w-5xl">
            <div class="lp-footer-main flex flex-col gap-8">
                <div class="min-w-0 space-y-3">
                    @if ($siteLogoUrl !== '')
                        <div class="lp-site-footer-logo flex items-center">
                            @include('appwebsitebuilder::partials.landing.site-logo-mark', [
                                'siteName' => $siteName,
                                'siteLogoUrl' => $siteLogoUrl,
                                'brand' => $brand,
                            ])
                        </div>
                    @else
                        <p class="text-lg font-bold tracking-tight text-white">{{ $siteName }}</p>
                    @endif
                    <p class="max-w-xs text-sm text-white/70">{{ $footerTagline }}</p>
                </div>
                <div class="lp-footer-links grid min-w-0 gap-6 text-sm">
                    <div>
                        <p class="font-semibold text-white/90">{{ $footerExploreHeading }}</p>
                        @if ($footerExploreSubheading !== '')
                            <p class="mt-1 text-xs text-white/55">{{ $footerExploreSubheading }}</p>
                        @endif
                        <ul class="mt-2 space-y-1.5 text-white/65">
                            @foreach ($navLinks as $link)
                                <li><a href="{{ $link['href'] }}" class="hover:text-white">{{ $link['label'] }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                    <div>
                        <p class="font-semibold text-white/90">{{ $footerConnectHeading }}</p>
                        <ul class="lp-footer-social mt-2 flex gap-3">
                            @if ($footerFacebookUrl !== '')
                                <li><a href="{{ $footerFacebookUrl }}" class="hover:text-white" aria-label="Facebook" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-facebook"></i></a></li>
                            @else
                                <li><span class="text-white/40" aria-label="Facebook"><i class="fa-brands fa-facebook"></i></span></li>
                            @endif
                            @if ($footerInstagramUrl !== '')
                                <li><a href="{{ $footerInstagramUrl }}" class="hover:text-white" aria-label="Instagram" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-instagram"></i></a></li>
                            @else
                                <li><span class="text-white/40" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></span></li>
                            @endif
                            @if ($footerLinkedinUrl !== '')
                                <li><a href="{{ $footerLinkedinUrl }}" class="hover:text-white" aria-label="LinkedIn" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-linkedin-in"></i></a></li>
                            @else
                                <li><span class="text-white/40" aria-label="LinkedIn"><i class="fa-brands fa-linkedin-in"></i></span></li>
                            @endif
                        </ul>
                    </div>
                </div>
            </div>
            <p class="mt-8 border-t border-white/10 pt-6 text-center text-xs text-white/50">
                {{ $footerCopyrightText }}
            </p>
        </div>
    </footer>
</div>
