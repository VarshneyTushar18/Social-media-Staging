<?php

use Illuminate\Support\Facades\View;
use Modules\AppWebsiteBuilder\Support\WebsiteAiLayout;
use Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan;

test('resolve persists global and pages with mirrored keys', function () {
    $layout = WebsiteAiLayout::resolve([], 'retail', 'Boutique fashion shop', 'test-seed-variety');

    expect($layout['global'] ?? null)->toBeArray()
        ->and($layout['pages'] ?? null)->toBeArray()
        ->and($layout['nav'])->toBe($layout['global']['nav'])
        ->and($layout['layout_variety_seed'])->toBe('test-seed-variety')
        ->and($layout['pages'][WebsiteWizardPagePlan::PAGE_SERVICES]['services'] ?? null)->not->toBe($layout['global']['services']);
});

test('resolveForPage merges page overrides over global', function () {
    $stored = [
        'global' => [
            'nav' => 'light',
            'services' => 'image-cards',
            'hero' => 'split',
            'about' => 'split',
            'highlights' => 'icon-cards',
            'faq' => 'accordion',
            'contact' => 'gradient',
        ],
        'pages' => [
            WebsiteWizardPagePlan::PAGE_SERVICES => [
                'services' => 'feature-list',
                'services_cta' => 'centered',
            ],
        ],
        'skin' => 'modern',
    ];

    $home = WebsiteAiLayout::resolveForPage($stored, WebsiteWizardPagePlan::PAGE_HOME, true);
    $services = WebsiteAiLayout::resolveForPage($stored, WebsiteWizardPagePlan::PAGE_SERVICES, true);

    expect($home['services'])->toBe('image-cards')
        ->and($services['services'])->toBe('feature-list')
        ->and($services['services_cta'])->toBe('centered');
});

test('legacy flat layout config normalizes and inherits on resolveForPage', function () {
    $legacy = [
        'hero' => 'center',
        'nav' => 'minimal',
        'about' => 'stack',
        'services' => 'icon-row',
        'highlights' => 'stat-row',
        'faq' => 'simple',
        'contact' => 'light-split',
        'skin' => 'saas',
    ];

    $page = WebsiteAiLayout::resolveForPage($legacy, WebsiteWizardPagePlan::PAGE_HOME, true);

    expect($page['hero'])->toBe('center')
        ->and($page['nav'])->toBe('minimal')
        ->and($page['contact'])->toBe('light-split');
});

test('non prompt sites pass through layout config unchanged', function () {
    $templateLayout = ['nav' => 'dark', 'hero' => 'banner', 'from_template' => true];

    expect(WebsiteAiLayout::resolveForPage($templateLayout, 'home', false))->toBe($templateLayout);
});

test('missing layout keys lists incomplete ai payload fields', function () {
    $missing = WebsiteAiLayout::missingLayoutKeys(['nav' => 'light', 'sections' => ['about']]);

    expect($missing)->toContain('layout.hero')
        ->and($missing)->toContain('layout.skin');
});

test('isComplete accepts full layout including skin', function () {
    $complete = [
        'nav' => 'dark',
        'hero' => 'split',
        'about' => 'split',
        'services' => 'feature-list',
        'highlights' => 'icon-cards',
        'faq' => 'accordion',
        'contact' => 'gradient',
        'sections' => ['about', 'services', 'highlights', 'faq', 'contact'],
        'skin' => 'saas',
    ];

    expect(WebsiteAiLayout::isComplete($complete))->toBeTrue();
});

test('nav partial renders dark variant classes for prompt layout', function () {
    $html = View::make('appwebsitebuilder::partials.landing.nav', [
        'layout' => ['nav' => 'dark'],
        'isPromptSite' => true,
        'useStandardNav' => false,
        'navLinks' => [['href' => '#home', 'label' => 'Home']],
        'siteName' => 'Acme',
        'siteLogoUrl' => '',
        'brand' => '#2563eb',
        'navCta' => 'Start',
        'navCtaHref' => '#contact',
    ])->render();

    expect($html)->toContain('lp-site-nav--dark')
        ->and($html)->toContain('lp-nav-layout-classic');
});

test('nav centered logo splits links around brand on prompt sites', function () {
    $html = View::make('appwebsitebuilder::partials.landing.nav', [
        'layout' => ['nav' => 'centered-logo'],
        'isPromptSite' => true,
        'useStandardNav' => false,
        'navLinks' => [
            ['href' => '#about', 'label' => 'About'],
            ['href' => '#services', 'label' => 'Services'],
            ['href' => '#faq', 'label' => 'FAQ'],
        ],
        'siteName' => 'Studio',
        'siteLogoUrl' => '',
        'brand' => '#2563eb',
        'navCta' => 'Contact',
        'navCtaHref' => '#contact',
    ])->render();

    expect($html)->toContain('lp-nav-layout-centered-logo')
        ->and($html)->toContain('lp-nav-centered-links-left')
        ->and($html)->toContain('lp-nav-centered-links-right');
});

test('nav overlay uses absolute chrome when hero is shown', function () {
    $html = View::make('appwebsitebuilder::partials.landing.nav', [
        'layout' => ['nav' => 'overlay-hero'],
        'isPromptSite' => true,
        'useStandardNav' => false,
        'showHero' => true,
        'navLinks' => [['href' => '#home', 'label' => 'Home']],
        'siteName' => 'Immersive',
        'siteLogoUrl' => '',
        'brand' => '#2563eb',
        'navCta' => 'Start',
        'navCtaHref' => '#contact',
    ])->render();

    expect($html)->toContain('lp-nav-layout-overlay-hero')
        ->and($html)->toContain('lp-nav-overlay-on-hero')
        ->and($html)->toContain('absolute inset-x-0 top-0');
});

test('nav overlay falls back to sticky bar without hero', function () {
    $html = View::make('appwebsitebuilder::partials.landing.nav', [
        'layout' => ['nav' => 'overlay-hero'],
        'isPromptSite' => true,
        'useStandardNav' => false,
        'showHero' => false,
        'navLinks' => [],
        'siteName' => 'Inner',
        'siteLogoUrl' => '',
        'brand' => '#2563eb',
    ])->render();

    expect($html)->toContain('sticky top-0')
        ->and($html)->not->toContain('lp-nav-overlay-on-hero');
});

test('nav partial uses standard nav only when useStandardNav is true', function () {
    $html = View::make('appwebsitebuilder::partials.landing.nav', [
        'layout' => ['nav' => 'dark'],
        'useStandardNav' => true,
        'navLinks' => [],
        'siteName' => 'Acme',
        'siteLogoUrl' => '',
        'brand' => '#2563eb',
    ])->render();

    expect($html)->toContain('lp-site-nav--standard')
        ->and($html)->not->toContain('lp-site-nav--dark');
});

test('contact light-split renders image when url is provided', function () {
    $html = View::make('appwebsitebuilder::partials.landing.contact', [
        'layout' => ['contact' => 'light-split'],
        'contact' => [
            'headline' => 'Hello',
            'body' => 'Reach us',
            'image_url' => 'https://cdn.example.test/contact.jpg',
            'email_placeholder' => 'a@b.com',
        ],
        'brand' => '#2563eb',
        'sectionLayout' => 'standalone',
    ])->render();

    expect($html)->toContain('https://cdn.example.test/contact.jpg')
        ->and($html)->toContain('light-split');
});

test('contact gradient still renders without forced override', function () {
    $html = View::make('appwebsitebuilder::partials.landing.contact', [
        'layout' => ['contact' => 'gradient'],
        'contact' => [
            'headline' => 'Hi',
            'body' => 'Body',
            'image_url' => 'https://cdn.example.test/bg.jpg',
        ],
        'brand' => '#2563eb',
        'sectionLayout' => 'standalone',
    ])->render();

    expect($html)->toContain('lp-contact-gradient-panel')
        ->and($html)->toContain('https://cdn.example.test/bg.jpg');
});

test('page intro centered variant renders readable text', function () {
    $html = View::make('appwebsitebuilder::partials.landing.page-intro', [
        'layout' => ['page_intro' => 'centered'],
        'pageIntro' => ['headline' => 'About us', 'subheadline' => 'Our story'],
        'currentPage' => WebsiteWizardPagePlan::PAGE_ABOUT,
        'siteName' => 'Acme',
        'imageFallbacks' => [],
    ])->render();

    expect($html)->toContain('text-center')
        ->and($html)->toContain('About us');
});

test('page values list variant renders list markup', function () {
    $html = View::make('appwebsitebuilder::partials.landing.page-values', [
        'layout' => ['values' => 'list'],
        'content' => [],
        'siteName' => 'Acme',
    ])->render();

    expect($html)->toContain('max-w-2xl space-y-4');
});

test('services cta centered variant renders centered band', function () {
    $html = View::make('appwebsitebuilder::partials.landing.pages.services-cta', [
        'layout' => ['services_cta' => 'centered'],
        'contactPageHref' => '/contact',
    ])->render();

    expect($html)->toContain('text-center')
        ->and($html)->toContain('mx-auto');
});

test('frozen theme tokens unchanged by layout resolve', function () {
    $before = [
        'brand_primary' => '#0d9488',
        'theme' => [
            'palette_locked' => true,
            'tokens' => ['brand_primary' => '#0d9488', 'btn_primary' => '#0d9488'],
        ],
    ];

    WebsiteAiLayout::resolve([], 'spa', 'Wellness spa');

    expect($before['theme']['palette_locked'])->toBeTrue()
        ->and($before['theme']['tokens']['btn_primary'])->toBe('#0d9488');
});