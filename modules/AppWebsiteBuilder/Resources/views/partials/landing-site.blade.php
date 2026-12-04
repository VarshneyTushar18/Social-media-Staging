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

    $structureDriven = \Modules\AppWebsiteBuilder\Support\WebsiteStructuredSections::usesStructureDriven($content);

    if ($structureDriven) {
        $hero = \Modules\AppWebsiteBuilder\Support\WebsiteStructuredSections::sectionByType(
            $content,
            \Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan::PAGE_HOME,
            'hero',
        );
    } else {
        $hero = collect($sections)->first(fn ($s) => strtolower((string) data_get($s, 'type')) === 'hero') ?? [];
    }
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

    $designPhase3 = \Modules\AppWebsiteBuilder\Support\WebsiteDesignPhase3::contentHasPhase3($content);

    if (is_array($content['layout_config'] ?? null)) {
        $layout = $isPromptSite
            ? \Modules\AppWebsiteBuilder\Support\WebsiteAiLayout::resolveForPage($content['layout_config'], $currentPage, true, $designPhase3)
            : $content['layout_config'];
    } elseif (($content['source'] ?? '') === 'ai' || ($content['generation_mode'] ?? '') === 'prompt') {
        $resolvedLayout = \Modules\AppWebsiteBuilder\Support\WebsiteAiLayout::resolve(
            [],
            (string) data_get($content, 'site_type', data_get($site, 'site_type', '')),
            (string) data_get($content, 'user_prompt', ''),
            '',
            $designPhase3,
        );
        $layout = $isPromptSite
            ? \Modules\AppWebsiteBuilder\Support\WebsiteAiLayout::resolveForPage($resolvedLayout, $currentPage, true, $designPhase3)
            : $resolvedLayout;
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
        $storedLayout = is_array($content['layout_config'] ?? null) ? $content['layout_config'] : [];
        $storedSkin = \Modules\AppWebsiteBuilder\Support\WebsiteAiLayout::readStoredSkin($storedLayout);
        if ($storedSkin !== null) {
            $layout['skin'] = $storedSkin;
        } else {
            // Display-only until `php artisan website-builder:backfill-prompt-skins` persists skin (no DB write on render).
            $layout['skin'] = \Modules\AppWebsiteBuilder\Support\WebsiteAiLayout::inferSkin(
                (string) data_get($content, 'user_prompt', ''),
                (string) data_get($content, 'site_type', $site->name ?? ''),
            );
        }
    } elseif (empty($layout['skin'] ?? null)) {
        $layout['skin'] = 'modern';
    }

    $templateKey = (string) ($layout['template_key'] ?? $templateIdFromContent ?: 'default');
    $sectionOrder = \Modules\AppWebsiteBuilder\Support\WebsiteMultiPage::bodySectionOrderForPage($content, $currentPage);

    $showHero = \Modules\AppWebsiteBuilder\Support\WebsiteMultiPage::usesMultiPage($content)
        ? $currentPage === \Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan::PAGE_HOME
        : (bool) ($content['show_hero'] ?? true);

    if ($structureDriven && $currentPage === \Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan::PAGE_HOME) {
        $orders = is_array($content['page_section_orders']['home'] ?? null)
            ? $content['page_section_orders']['home']
            : (is_array($content['page_section_orders'][\Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan::PAGE_HOME] ?? null)
                ? $content['page_section_orders'][\Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan::PAGE_HOME]
                : []);
        $showHero = in_array('hero', $orders, true) && $hero !== [];
    }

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
    $contentForCss = $content;
    $contentForCss['theme'] = $themeForCss;
    $themeCssVars = \Modules\AppWebsiteBuilder\Support\WebsiteThemeTokens::cssVariablesForContent($contentForCss);
    $designDiversityRenderPre = $isPromptSite
        && \Modules\AppWebsiteBuilder\Support\WebsiteCompositionRender::shouldRenderDiversity($content, $isPromptSite);
    if ($designDiversityRenderPre) {
        $themeCssVars = array_merge(
            $themeCssVars,
            \Modules\AppWebsiteBuilder\Support\WebsiteCompositionRender::typographyCssVariables($content, $isPromptSite),
        );
    }

    $designV2 = (int) data_get($content, 'design_version', 0) === 2;
    $designPhase3 = $designPhase3 ?? \Modules\AppWebsiteBuilder\Support\WebsiteDesignPhase3::contentHasPhase3($content);
    $v2FontsInHead = (bool) ($v2FontsInHead ?? false);

    $useThemeClasses = $theme !== [] && ($isPromptSite || ($theme['source'] ?? '') === 'ai');
    $themeClasses = $useThemeClasses
        ? \Modules\AppWebsiteBuilder\Support\WebsiteAiTheme::bodyClasses($theme)
        : [];

    if ($themeClasses === [] && $isPromptSite) {
        $themeClasses = ['lp-theme-prompt', 'lp-surface-light'];
    }

    $promptSurface = (string) ($theme['surface'] ?? 'light');
    $promptSurfaceIsDark = $promptSurface === 'dark' || in_array('lp-surface-dark', $themeClasses, true);
    $visualSkin = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($layout['skin'] ?? 'modern')));
    if ($visualSkin === '') {
        $visualSkin = 'modern';
    }

    $compositionModifierClasses = $isPromptSite
        ? \Modules\AppWebsiteBuilder\Support\WebsiteCompositionRender::modifierBodyClasses($content, $isPromptSite)
        : [];
    $heroComposition = $isPromptSite
        ? \Modules\AppWebsiteBuilder\Support\WebsiteCompositionRender::effectiveHeroStructure($content, $layout)
        : (string) ($layout['hero'] ?? 'split');
    $designDiversityRender = $isPromptSite
        && \Modules\AppWebsiteBuilder\Support\WebsiteCompositionRender::shouldRenderDiversity($content, $isPromptSite);

    $landingClasses = trim(
        'lp-landing min-h-full text-slate-900 lp-tpl-'
        .str_replace(['_', '.'], '-', $templateKey)
        .' lp-skin-'.$visualSkin
        .' '.implode(' ', $themeClasses)
        .' '.implode(' ', $compositionModifierClasses)
        .($designV2 ? ' lp-v2' : '')
        .($embedCardMode ? ' lp-embed-card' : '')
    );
    if (! in_array('lp-surface-dark', $themeClasses, true) && ! in_array('lp-surface-warm', $themeClasses, true) && ! in_array('lp-surface-cool', $themeClasses, true)) {
        $landingClasses .= ' bg-white';
    }

    $heroHeadlineCompact = $designV2 && (string) data_get($content, 'hero_headline_density', '') === 'compact';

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

    if ($structureDriven) {
        $legacyFromStructure = \Modules\AppWebsiteBuilder\Support\WebsiteStructuredSections::hydrateLegacyVariables($content, $currentPage);
        foreach ($legacyFromStructure as $varKey => $varData) {
            if (${$varKey} === [] && $varData !== []) {
                ${$varKey} = $varData;
            }
        }
    }

    if ($isSubpage) {
        $subVars = \Modules\AppWebsiteBuilder\Support\WebsiteMultiPage::hydrateSectionVariables($content, $currentPage);
        $about = $subVars['about'] !== [] ? $subVars['about'] : $homeSectionVars['about'];
        $services = $subVars['services'] !== [] ? $subVars['services'] : $homeSectionVars['services'];
        $contact = $subVars['contact'] !== [] ? $subVars['contact'] : $homeSectionVars['contact'];
        $blog = $subVars['blog'];
        $highlights = $homeSectionVars['highlights'];
        $faq = $homeSectionVars['faq'];

        if ($structureDriven) {
            $subLegacy = \Modules\AppWebsiteBuilder\Support\WebsiteStructuredSections::hydrateLegacyVariables($content, $currentPage);
            $about = $subLegacy['about'] !== [] ? $subLegacy['about'] : $about;
            $services = $subLegacy['services'] !== [] ? $subLegacy['services'] : $services;
            $contact = $subLegacy['contact'] !== [] ? $subLegacy['contact'] : $contact;
            $highlights = $subLegacy['highlights'] !== [] ? $subLegacy['highlights'] : $highlights;
            $faq = $subLegacy['faq'] !== [] ? $subLegacy['faq'] : $faq;
        }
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

@if ($designV2 && ! $v2FontsInHead)
    @include('appwebsitebuilder::partials.landing.v2-fonts', ['content' => $content])
@endif
@include('appwebsitebuilder::partials.landing.responsive-styles')
@include('appwebsitebuilder::partials.landing.template-skin-styles')
@include('appwebsitebuilder::partials.landing.brand-pattern-styles')
@if ($themeClasses !== [])
    @include('appwebsitebuilder::partials.landing.prompt-theme-styles')
@endif
@if ($isPromptSite)
    @include('appwebsitebuilder::partials.landing.section-background-styles')
    @include('appwebsitebuilder::partials.landing.section-composition-styles')
    @include('appwebsitebuilder::partials.landing.prompt-skin-consistency')
@endif
@if ($designDiversityRender ?? false)
    @include('appwebsitebuilder::partials.landing.v2-composition-diversity-styles')
    @include('appwebsitebuilder::partials.landing.v2-typography-mood-styles')
@endif
@if ($designV2)
    @include('appwebsitebuilder::partials.landing.v2-base-styles')
    @include('appwebsitebuilder::partials.landing.v2-card-styles')
    @include('appwebsitebuilder::partials.landing.v2-skin-styles')
    @if ($designPhase3)
        @include('appwebsitebuilder::partials.landing.v2-layout-phase3-styles')
        @include('appwebsitebuilder::partials.landing.v2-motion')
    @endif
@endif

<div
    class="{{ $landingClasses }}"
    style="{{ collect($themeCssVars)->map(fn ($v, $k) => $k.': '.$v)->implode('; ') }}"
    @unless ($embedCardMode)
        x-data="{ mobileNav: false }"
        x-on:keydown.escape.window="mobileNav = false"
    @endunless
>
    @include('appwebsitebuilder::partials.landing.nav', [
        'useStandardNav' => ! $isPromptSite,
        'showHero' => $showHero,
    ])

    @if ($showHero)
        @include('appwebsitebuilder::partials.landing.hero')
    @endif

    @if ($isSubpage)
        @include('appwebsitebuilder::partials.landing.page-intro')
    @endif

    @php
        $promptSectionRenderIndex = 0;
        $promptSeparateHighlightsFromServices = $isPromptSite
            && $currentPage === \Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan::PAGE_HOME
            && \Modules\AppWebsiteBuilder\Support\WebsiteSectionComposition::shouldSeparateHighlightsFromServices(
                (string) ($layout['services'] ?? ''),
                (string) ($layout['highlights'] ?? ''),
                true,
            );
        $slotSectionOrder = \Modules\AppWebsiteBuilder\Support\WebsiteMultiPage::bodySectionSlotOrderForPage($content, $currentPage);
        $useSlotDrivenRender = $structureDriven && $slotSectionOrder !== [];
        $bodyLoopItems = $useSlotDrivenRender ? $slotSectionOrder : $sectionOrder;
    @endphp
    @foreach ($bodyLoopItems as $loopItem)
        @php
            if ($useSlotDrivenRender) {
                $sectionSlot = (string) $loopItem;
                $sectionKey = \Modules\AppWebsiteBuilder\Support\WebsiteSectionSlots::sectionTypeForSlot($content, $currentPage, $sectionSlot);
            } else {
                $sectionSlot = '';
                $sectionKey = (string) $loopItem;
            }
        @endphp
        @if (
            $useSlotDrivenRender
            && \Modules\AppWebsiteBuilder\Support\WebsiteMultiPage::usesMultiPage($content)
            && $currentPage !== \Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan::PAGE_HOME
            && ! \Modules\AppWebsiteBuilder\Support\WebsiteSubpageLayout::shouldRenderSlot($sectionSlot, $currentPage, $content)
        )
            @continue
        @endif
        @if (
            ! $useSlotDrivenRender
            && \Modules\AppWebsiteBuilder\Support\WebsiteMultiPage::usesMultiPage($content)
            && $currentPage !== \Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan::PAGE_HOME
            && ! \Modules\AppWebsiteBuilder\Support\WebsiteSubpageLayout::shouldRenderSection($sectionKey, $currentPage, $content)
        )
            @continue
        @endif
        @if ($renderFaqContactSplit && $sectionKey === 'faq')
            @include('appwebsitebuilder::partials.landing.faq-contact-split', [
                'splitCta' => 'contact',
                'sectionBackgroundClasses' => $isPromptSite
                    ? \Modules\AppWebsiteBuilder\Support\WebsiteSectionBackground::classesFor('faq', $promptSectionRenderIndex, $layout)
                    : '',
            ])
            @php
                if ($isPromptSite) {
                    $promptSectionRenderIndex++;
                }
            @endphp
            @continue
        @endif
        @if ($renderFaqContactSplit && $sectionKey === 'contact')
            @continue
        @endif
        @if ($renderServicesFaqSplit && $sectionKey === 'faqs')
            @include('appwebsitebuilder::partials.landing.faq-contact-split', [
                'splitCta' => 'services-cta',
                'sectionBackgroundClasses' => $isPromptSite
                    ? \Modules\AppWebsiteBuilder\Support\WebsiteSectionBackground::classesFor('faqs', $promptSectionRenderIndex, $layout)
                    : '',
            ])
            @php
                if ($isPromptSite) {
                    $promptSectionRenderIndex++;
                }
            @endphp
            @continue
        @endif
        @if ($renderServicesFaqSplit && $sectionKey === 'cta')
            @continue
        @endif
        @php
            $sectionPartial = \Modules\AppWebsiteBuilder\Support\WebsitePageSectionBlueprint::partialView($sectionKey);
            if ($sectionPartial === null && $structureDriven) {
                $sectionPartial = 'appwebsitebuilder::partials.landing.generic-section';
            }
            $structuredSection = $structureDriven
                ? ($useSlotDrivenRender && $sectionSlot !== ''
                    ? \Modules\AppWebsiteBuilder\Support\WebsiteStructuredSections::sectionBySlot($content, $currentPage, $sectionSlot)
                    : \Modules\AppWebsiteBuilder\Support\WebsiteStructuredSections::sectionByType($content, $currentPage, $sectionKey))
                : [];
        @endphp
        @if ($sectionPartial !== null)
            @php
                $sectionBackgroundClasses = $isPromptSite
                    ? \Modules\AppWebsiteBuilder\Support\WebsiteSectionBackground::classesFor($sectionKey, $promptSectionRenderIndex, $layout)
                    : '';
            @endphp
            @include($sectionPartial, [
                'structuredSection' => $structuredSection,
                'sectionBackgroundClasses' => $sectionBackgroundClasses,
                'visualSeparateFromServices' => $sectionKey === 'highlights' && $promptSeparateHighlightsFromServices,
                'designPhase3' => $designPhase3,
            ])
            @php
                if ($isPromptSite) {
                    $promptSectionRenderIndex++;
                }
            @endphp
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
