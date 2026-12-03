<?php

namespace Modules\AppWebsiteBuilder\Support;

/**
 * Canonical multi-page section map (hero and footer render outside this order on home).
 */
final class WebsitePageSectionBlueprint
{
    /**
     * @var array<string, list<string>>
     */
    private const BLUEPRINT = [
        WebsiteWizardPagePlan::PAGE_HOME => ['about', 'services', 'highlights', 'faq', 'contact'],
        WebsiteWizardPagePlan::PAGE_ABOUT => ['mission_vision', 'values', 'team'],
        WebsiteWizardPagePlan::PAGE_SERVICES => ['details', 'process', 'faqs', 'cta'],
        WebsiteWizardPagePlan::PAGE_BLOG => ['listing', 'featured_post', 'single_post', 'newsletter'],
        WebsiteWizardPagePlan::PAGE_CONTACT => ['form'],
    ];

    /**
     * @return list<string>
     */
    public static function sectionsForPage(string $pageKey): array
    {
        return self::BLUEPRINT[$pageKey] ?? [];
    }

    /**
     * Body sections rendered on home (hero and footer are separate).
     *
     * @return list<string>
     */
    public static function homeBodySections(): array
    {
        return self::BLUEPRINT[WebsiteWizardPagePlan::PAGE_HOME];
    }

    /**
     * Blade view for a section key on a given page, if defined.
     */
    public static function partialView(string $sectionKey): ?string
    {
        if ($sectionKey === 'details') {
            return 'appwebsitebuilder::partials.landing.services';
        }

        $map = [
            'about' => 'appwebsitebuilder::partials.landing.about',
            'services' => 'appwebsitebuilder::partials.landing.services',
            'highlights' => 'appwebsitebuilder::partials.landing.highlights',
            'faq' => 'appwebsitebuilder::partials.landing.faq',
            'contact' => 'appwebsitebuilder::partials.landing.contact',
            'mission_vision' => 'appwebsitebuilder::partials.landing.pages.about-mission-vision',
            'values' => 'appwebsitebuilder::partials.landing.page-values',
            'team' => 'appwebsitebuilder::partials.landing.pages.about-team',
            'process' => 'appwebsitebuilder::partials.landing.page-process',
            'faqs' => 'appwebsitebuilder::partials.landing.faq',
            'cta' => 'appwebsitebuilder::partials.landing.pages.services-cta',
            'listing' => 'appwebsitebuilder::partials.landing.page-posts',
            'featured_post' => 'appwebsitebuilder::partials.landing.pages.blog-featured',
            'single_post' => 'appwebsitebuilder::partials.landing.pages.blog-single',
            'newsletter' => 'appwebsitebuilder::partials.landing.pages.blog-newsletter',
            'form' => 'appwebsitebuilder::partials.landing.pages.contact-form',
            'generic' => 'appwebsitebuilder::partials.landing.generic-section',
        ];

        return $map[$sectionKey] ?? null;
    }

    /**
     * @return array<string, list<string>>
     */
    public static function asArray(): array
    {
        $home = array_merge(['hero'], self::BLUEPRINT[WebsiteWizardPagePlan::PAGE_HOME], ['footer']);

        return [
            WebsiteWizardPagePlan::PAGE_HOME => $home,
            WebsiteWizardPagePlan::PAGE_ABOUT => self::BLUEPRINT[WebsiteWizardPagePlan::PAGE_ABOUT],
            WebsiteWizardPagePlan::PAGE_SERVICES => self::BLUEPRINT[WebsiteWizardPagePlan::PAGE_SERVICES],
            WebsiteWizardPagePlan::PAGE_BLOG => self::BLUEPRINT[WebsiteWizardPagePlan::PAGE_BLOG],
            WebsiteWizardPagePlan::PAGE_CONTACT => self::BLUEPRINT[WebsiteWizardPagePlan::PAGE_CONTACT],
        ];
    }
}