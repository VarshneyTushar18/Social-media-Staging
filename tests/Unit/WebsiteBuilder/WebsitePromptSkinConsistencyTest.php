<?php

use Illuminate\Support\Facades\View;
use Modules\AppWebsiteBuilder\Support\WebsiteAiLayout;
use Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan;

test('landing hub includes skin class and prompt skin stylesheet hook for prompt sites', function () {
    $html = View::make('appwebsitebuilder::partials.landing.prompt-skin-consistency')->render();

    expect($html)->toContain('lp-theme-prompt.lp-skin-modern')
        ->and($html)->toContain('lp-theme-prompt.lp-skin-studio')
        ->and($html)->toContain('focus-visible');
});

test('page intro banner includes subpage overlay hooks used by skin css', function () {
    $html = View::make('appwebsitebuilder::partials.landing.page-intro', [
        'pageIntro' => [
            'eyebrow' => 'Story',
            'headline' => 'About us',
            'subheadline' => 'Our journey',
            'image_url' => 'https://cdn.example.test/banner.jpg',
        ],
        'layout' => ['page_intro' => 'standard'],
        'currentPage' => WebsiteWizardPagePlan::PAGE_ABOUT,
        'imageFallbacks' => ['about' => ''],
    ])->render();

    expect($html)->toContain('lp-subpage-banner--has-bg')
        ->and($html)->toContain('lp-subpage-banner-overlay');
});

test('resolveForPage keeps global skin when page overrides services layout only', function () {
    $stored = [
        'global' => [
            'nav' => 'light',
            'hero' => 'split',
            'about' => 'split',
            'services' => 'icon-row',
            'highlights' => 'icon-cards',
            'faq' => 'accordion',
            'contact' => 'gradient',
            'skin' => 'studio',
        ],
        'pages' => [
            WebsiteWizardPagePlan::PAGE_SERVICES => [
                'services' => 'feature-list',
                'services_cta' => 'banner',
            ],
        ],
        'skin' => 'studio',
    ];

    $servicesPage = WebsiteAiLayout::resolveForPage($stored, WebsiteWizardPagePlan::PAGE_SERVICES, true);

    expect($servicesPage['skin'])->toBe('studio')
        ->and($servicesPage['services'])->toBe('feature-list');
});

test('modern skin studio rules do not require non prompt theme class', function () {
    $html = View::make('appwebsitebuilder::partials.landing.services', [
        'services' => ['items' => [['title' => 'Design', 'description' => 'Brand systems']]],
        'layout' => ['services' => 'feature-list'],
        'isPromptSite' => true,
        'isSubpage' => true,
        'brand' => '#2563eb',
        'imageFallbacks' => [],
    ])->render();

    expect($html)->toContain('lp-services-layout-feature-list');
});

test('template services path unchanged without prompt flag', function () {
    $html = View::make('appwebsitebuilder::partials.landing.services', [
        'services' => ['items' => [['title' => 'A', 'description' => 'B']]],
        'layout' => ['services' => 'feature-list'],
        'isPromptSite' => false,
        'isSubpage' => false,
        'brand' => '#2563eb',
        'imageFallbacks' => [],
    ])->render();

    expect($html)->toContain('lp-service-square-card')
        ->and($html)->not->toContain('lp-service-feature-row');
});

test('brand pattern stylesheet references studio and modern subpage overlays', function () {
    $html = View::make('appwebsitebuilder::partials.landing.brand-pattern-styles')->render();

    expect($html)->toContain('lp-skin-studio .lp-subpage-banner--has-bg')
        ->and($html)->toContain('lp-skin-modern .lp-subpage-banner--has-bg')
        ->and($html)->toContain('border-radius: 0 !important');
});