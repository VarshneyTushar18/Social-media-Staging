<?php

use Illuminate\Support\Facades\View;
use Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan;

test('landing includes container-query responsive stylesheet', function () {
    $html = View::make('appwebsitebuilder::partials.landing.responsive-styles')->render();

    expect($html)->toContain('container-type: inline-size')
        ->and($html)->toContain('container-name: lp')
        ->and($html)->toContain('@container lp (min-width: 64rem)')
        ->and($html)->toContain('@container lp (max-width: 26rem)')
        ->and($html)->toContain('overflow-x: clip')
        ->and($html)->toContain('lp-grid-4')
        ->and($html)->toContain('repeat(4, minmax(0, 1fr))')
        ->and($html)->not->toContain('preview-device-frame');
});

test('shared preview override partial is included from site preview', function () {
    $preview = file_get_contents(base_path('modules/AppWebsiteBuilder/Resources/views/livewire/website-site-preview.blade.php'));

    expect($preview)->toContain('landing.landing-preview-device-overrides')
        ->and($preview)->not->toContain('preview-device-frame[data-device="mobile"] .lp-grid-2');
});

test('shared preview override partial is included from landing preview layout', function () {
    $layout = file_get_contents(base_path('modules/AppWebsiteBuilder/Resources/views/layouts/landing-preview.blade.php'));

    expect($layout)->toContain('landing.landing-preview-device-overrides')
        ->and($layout)->not->toContain('preview-device-frame[data-device="tablet"] .lp-grid-3');
});

test('preview override partial scopes device frames', function () {
    $html = View::make('appwebsitebuilder::partials.landing.landing-preview-device-overrides')->render();

    expect($html)->toContain('preview-device-frame[data-device="mobile"]')
        ->and($html)->toContain('preview-device-frame[data-device="desktop"]')
        ->and($html)->toContain('lp-service-feature-row')
        ->and($html)->toContain('lp-generic-sidebyside');
});

test('prompt services feature-list uses container classes not viewport sm grid cols', function () {
    $html = View::make('appwebsitebuilder::partials.landing.services', [
        'services' => [
            'headline' => 'Our work',
            'items' => [
                ['title' => 'One', 'description' => 'Desc', 'icon' => 'star', 'image_url' => 'https://example.test/a.jpg'],
            ],
        ],
        'layout' => ['services' => 'feature-list'],
        'isPromptSite' => true,
        'brand' => '#3366ff',
        'imageFallbacks' => ['service' => ''],
        'currentPage' => WebsiteWizardPagePlan::PAGE_HOME,
        'isSubpage' => false,
    ])->render();

    expect($html)->toContain('lp-service-feature-row')
        ->and($html)->toContain('lp-service-feature-media')
        ->and($html)->not->toContain('sm:grid-cols-2');
});

test('prompt services icon-row uses lp-service-icon-grid', function () {
    $html = View::make('appwebsitebuilder::partials.landing.services', [
        'services' => [
            'headline' => 'Offerings',
            'items' => [
                ['title' => 'A', 'description' => 'Alpha', 'icon' => 'star'],
                ['title' => 'B', 'description' => 'Beta', 'icon' => 'bolt'],
            ],
        ],
        'layout' => ['services' => 'icon-row'],
        'isPromptSite' => true,
        'brand' => '#3366ff',
        'imageFallbacks' => [],
        'currentPage' => WebsiteWizardPagePlan::PAGE_HOME,
        'isSubpage' => false,
    ])->render();

    expect($html)->toContain('lp-service-icon-grid')
        ->and($html)->not->toContain('sm:grid-cols-2');
});

test('template services feature-list may still use legacy viewport grids when not prompt', function () {
    $html = View::make('appwebsitebuilder::partials.landing.services', [
        'services' => [
            'headline' => 'Legacy',
            'items' => [['title' => 'T', 'description' => 'D', 'icon' => 'star']],
        ],
        'layout' => ['services' => 'feature-list'],
        'isPromptSite' => false,
        'brand' => '#3366ff',
        'imageFallbacks' => [],
        'currentPage' => WebsiteWizardPagePlan::PAGE_HOME,
        'isSubpage' => false,
    ])->render();

    expect($html)->toContain('lp-grid-3')
        ->and($html)->not->toContain('lp-service-feature-row');
});

test('prompt generic media-left uses container sidebyside without lg order', function () {
    $html = View::make('appwebsitebuilder::partials.landing.generic-section', [
        'structuredSection' => [
            'headline' => 'Block',
            'body' => 'Copy',
            'image_url' => 'https://example.test/x.jpg',
        ],
        'layout' => ['generic_section' => 'media-left'],
        'isPromptSite' => true,
        'sectionBackgroundClasses' => '',
    ])->render();

    expect($html)->toContain('lp-generic-sidebyside')
        ->and($html)->toContain('lp-generic-layout-media-left')
        ->and($html)->toContain('lp-generic-copy')
        ->and($html)->toContain('lp-generic-media')
        ->and($html)->not->toContain('lg:order-');
});

test('prompt-only responsive css scopes lp-theme-prompt for service rows', function () {
    $css = file_get_contents(base_path('modules/AppWebsiteBuilder/Resources/views/partials/landing/responsive-styles.blade.php'));

    expect($css)->toContain('.lp-landing.lp-theme-prompt .lp-service-feature-row')
        ->and($css)->toContain('.lp-landing.lp-theme-prompt .lp-generic-layout-media-right');
});

test('published page template includes landing responsive hooks via landing-site', function () {
    $path = base_path('modules/AppWebsiteBuilder/Resources/views/partials/landing-site.blade.php');

    expect(file_get_contents($path))->toContain('landing.responsive-styles')
        ->and(file_get_contents($path))->not->toContain('landing-preview-device-overrides');
});

test('exported html document includes mobile viewport meta', function () {
    $path = base_path('modules/AppWebsiteBuilder/Resources/views/exports/landing-html.blade.php');

    expect(file_get_contents($path))->toContain('name="viewport"')
        ->and(file_get_contents($path))->toContain('width=device-width');
});

test('split page intro uses container-driven grid class', function () {
    $html = View::make('appwebsitebuilder::partials.landing.page-intro', [
        'pageIntro' => [
            'eyebrow' => 'About',
            'headline' => 'Our story',
            'subheadline' => 'Since 2010',
            'image_url' => 'https://cdn.example.test/about.jpg',
        ],
        'layout' => ['page_intro' => 'split'],
        'currentPage' => WebsiteWizardPagePlan::PAGE_ABOUT,
        'imageFallbacks' => ['about' => ''],
    ])->render();

    expect($html)->toContain('lp-cq-split')
        ->and($html)->not->toContain('lg:grid-cols-2');
});

test('highlights stat-row references lp-grid-4', function () {
    $html = View::make('appwebsitebuilder::partials.landing.highlights', [
        'highlights' => [
            'headline' => 'Stats',
            'items' => [
                ['title' => '1', 'description' => 'a', 'value' => '10%'],
                ['title' => '2', 'description' => 'b', 'value' => '20%'],
            ],
        ],
        'layout' => ['highlights' => 'stat-row'],
        'isPromptSite' => true,
        'siteName' => 'Acme',
        'brand' => '#00f',
        'sectionBackgroundClasses' => '',
    ])->render();

    expect($html)->toContain('lp-grid-4');
});

test('faq contact split uses container grid class', function () {
    $path = base_path('modules/AppWebsiteBuilder/Resources/views/partials/landing/faq-contact-split.blade.php');

    expect(file_get_contents($path))->toContain('lp-faq-contact-split__grid');
});

test('site preview lists three device presets without desktop', function () {
    $preview = file_get_contents(base_path('modules/AppWebsiteBuilder/Resources/views/livewire/website-site-preview.blade.php'));

    expect($preview)->toContain('max-w-[1280px]')
        ->and($preview)->toContain('max-w-[768px]')
        ->and($preview)->toContain('max-w-[390px]')
        ->and($preview)->not->toContain("'desktop'")
        ->and($preview)->not->toContain('max-w-[1440px]');
});

test('preview device normalization excludes desktop', function () {
    $php = file_get_contents(base_path('modules/AppWebsiteBuilder/Livewire/WebsiteSitePreview.php'));

    expect($php)->toContain("'laptop', 'tablet', 'mobile'")
        ->and($php)->not->toContain("'desktop'")
        ->and($php)->toContain("previewDevice = 'laptop'");
});