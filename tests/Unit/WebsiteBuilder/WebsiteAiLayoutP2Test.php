<?php

use Illuminate\Support\Facades\View;
use Modules\AppWebsiteBuilder\Support\WebsiteAiLayout;
use Modules\AppWebsiteBuilder\Support\WebsiteSectionBackground;
use Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan;

test('section background mode validates and defaults safely', function () {
    expect(WebsiteSectionBackground::sanitizeMode('alternate'))->toBe('alternate')
        ->and(WebsiteSectionBackground::sanitizeMode('nope'))->toBe('default');
});

test('alternate rhythm alternates default and muted bands', function () {
    $layout = ['section_background' => 'alternate'];

    expect(WebsiteSectionBackground::classesFor('about', 0, $layout))->toBe('lp-section-bg-default')
        ->and(WebsiteSectionBackground::classesFor('services', 1, $layout))->toBe('lp-section-bg-muted')
        ->and(WebsiteSectionBackground::classesFor('highlights', 2, $layout))->toBe('lp-section-bg-default');
});

test('per section background overrides beat global mode', function () {
    $layout = [
        'section_background' => 'muted',
        'section_backgrounds' => ['faq' => 'dark'],
    ];

    expect(WebsiteSectionBackground::classesFor('about', 0, $layout))->toBe('lp-section-bg-muted')
        ->and(WebsiteSectionBackground::classesFor('faq', 3, $layout))->toBe('lp-section-bg-dark lp-section-bg-invert');
});

test('legacy layout without section background leaves classes empty', function () {
    expect(WebsiteSectionBackground::classesFor('about', 0, ['nav' => 'light']))->toBe('');
});

test('gradient contact keeps transparent outer band under dark rhythm', function () {
    $layout = ['section_background' => 'dark', 'contact' => 'gradient'];

    expect(WebsiteSectionBackground::classesFor('contact', 4, $layout))->toBe('lp-section-bg-transparent');
});

test('resolve infers optional section background and generic section for prompt sites', function () {
    $layout = WebsiteAiLayout::resolve(
        ['section_background' => 'alternate', 'generic_section' => 'full-bleed'],
        'agency',
        'Creative studio',
        'p2-seed',
    );

    expect($layout['section_background'])->toBe('alternate')
        ->and($layout['generic_section'])->toBe('full-bleed')
        ->and(WebsiteAiLayout::missingLayoutKeys($layout))->toBe([]);
});

test('patchLayout validates optional keys and section background map', function () {
    $patched = WebsiteAiLayout::patchLayout([], [
        'section_background' => 'brand',
        'generic_section' => 'stack',
        'section_backgrounds' => ['about' => 'muted', 'bad' => 'neon'],
    ]);

    expect($patched['section_background'])->toBe('brand')
        ->and($patched['generic_section'])->toBe('stack')
        ->and($patched['section_backgrounds'])->toBe(['about' => 'muted']);
});

test('resolveForPage inherits section background and page generic override', function () {
    $stored = [
        'global' => [
            'nav' => 'light',
            'hero' => 'split',
            'about' => 'split',
            'services' => 'icon-row',
            'highlights' => 'icon-cards',
            'faq' => 'accordion',
            'contact' => 'gradient',
            'section_background' => 'alternate',
            'generic_section' => 'media-left',
        ],
        'pages' => [
            WebsiteWizardPagePlan::PAGE_SERVICES => [
                'generic_section' => 'media-right',
            ],
        ],
        'skin' => 'modern',
    ];

    $home = WebsiteAiLayout::resolveForPage($stored, WebsiteWizardPagePlan::PAGE_HOME, true);
    $services = WebsiteAiLayout::resolveForPage($stored, WebsiteWizardPagePlan::PAGE_SERVICES, true);

    expect($home['section_background'])->toBe('alternate')
        ->and($home['generic_section'])->toBe('media-left')
        ->and($services['generic_section'])->toBe('media-right')
        ->and($services['section_background'])->toBe('alternate');
});

test('about partial renders muted background class for prompt sites', function () {
    $html = View::make('appwebsitebuilder::partials.landing.about', [
        'about' => ['headline' => 'Our story', 'body' => 'We build things.'],
        'layout' => ['about' => 'split'],
        'isPromptSite' => true,
        'sectionBackgroundClasses' => 'lp-section-bg-muted',
        'imageFallbacks' => [],
        'content' => [],
        'site' => null,
        'navMode' => 'relative',
        'currentPage' => WebsiteWizardPagePlan::PAGE_HOME,
    ])->render();

    expect($html)->toContain('lp-section-bg-muted');
});

test('dark section band applies invert helper class for contrast', function () {
    $html = View::make('appwebsitebuilder::partials.landing.faq', [
        'faq' => ['headline' => 'FAQ', 'items' => [['question' => 'Q', 'answer' => 'A']]],
        'layout' => ['faq' => 'accordion'],
        'brand' => '#2563eb',
        'sectionBackgroundClasses' => 'lp-section-bg-dark lp-section-bg-invert',
    ])->render();

    expect($html)->toContain('lp-section-bg-dark')
        ->and($html)->toContain('lp-section-bg-invert');
});

test('generic section stack variant omits grid without image', function () {
    $html = View::make('appwebsitebuilder::partials.landing.generic-section', [
        'structuredSection' => ['type' => 'cta_band', 'headline' => 'Join us', 'body' => 'Today.'],
        'layout' => ['generic_section' => 'stack'],
        'isPromptSite' => true,
        'sectionBackgroundClasses' => '',
        'imageFallbacks' => [],
    ])->render();

    expect($html)->toContain('lp-generic-layout-stack')
        ->and($html)->not->toContain('lp-grid-2')
        ->and($html)->not->toContain('<img');
});

test('generic section media right places image after copy in markup order with grid', function () {
    $html = View::make('appwebsitebuilder::partials.landing.generic-section', [
        'structuredSection' => [
            'type' => 'feature',
            'headline' => 'Feature',
            'body' => 'Copy',
            'image_url' => 'https://cdn.example.test/right.jpg',
        ],
        'layout' => ['generic_section' => 'media-right'],
        'isPromptSite' => true,
        'imageFallbacks' => [],
    ])->render();

    expect($html)->toContain('lp-generic-layout-media-right')
        ->and($html)->toContain('lp-grid-2')
        ->and($html)->toContain('lp-generic-sidebyside')
        ->and($html)->toContain('lp-generic-copy')
        ->and($html)->toContain('lp-generic-media')
        ->and($html)->not->toContain('lg:order-')
        ->and($html)->toContain('https://cdn.example.test/right.jpg')
        ->and(strpos($html, 'lp-generic-copy') < strpos($html, 'lp-generic-media'))->toBeTrue();
});

test('generic section full bleed renders wide media wrapper', function () {
    $html = View::make('appwebsitebuilder::partials.landing.generic-section', [
        'structuredSection' => [
            'type' => 'showcase',
            'headline' => 'Showcase',
            'image_url' => 'https://cdn.example.test/bleed.jpg',
        ],
        'layout' => ['generic_section' => 'full-bleed'],
        'isPromptSite' => true,
        'imageFallbacks' => [],
    ])->render();

    expect($html)->toContain('lp-generic-bleed-media')
        ->and($html)->toContain('https://cdn.example.test/bleed.jpg');
});

test('prompt instructions mention section background and generic section options', function () {
    $instructions = WebsiteAiLayout::promptInstructions();

    expect($instructions)->toContain('section_background')
        ->and($instructions)->toContain('generic_section')
        ->and($instructions)->toContain('full-bleed');
});

test('frozen theme tokens unchanged when optional layout keys resolve', function () {
    $before = [
        'brand_primary' => '#6f4e37',
        'theme' => [
            'palette_locked' => true,
            'tokens' => ['brand_primary' => '#6f4e37', 'btn_primary' => '#6f4e37'],
        ],
    ];

  $layout = WebsiteAiLayout::resolve(
        ['section_background' => 'muted', 'generic_section' => 'stack'],
        'cafe',
        'Coffee shop',
        'theme-lock-p2',
    );

    expect($before['theme']['palette_locked'])->toBeTrue()
        ->and($before['theme']['tokens']['btn_primary'])->toBe('#6f4e37')
        ->and($layout['section_background'])->toBe('muted');
});

test('template manual partials ignore prompt background classes when not passed', function () {
    $html = View::make('appwebsitebuilder::partials.landing.about', [
        'about' => ['headline' => 'Our story'],
        'layout' => ['about' => 'split'],
        'isPromptSite' => false,
        'imageFallbacks' => [],
        'content' => [],
        'site' => null,
        'navMode' => 'relative',
        'currentPage' => WebsiteWizardPagePlan::PAGE_HOME,
    ])->render();

    expect($html)->toContain('lp-brand-section')
        ->and($html)->not->toContain('lp-section-bg-');
});

test('legacy generic prompt without layout key keeps media left grid with image', function () {
    $html = View::make('appwebsitebuilder::partials.landing.generic-section', [
        'structuredSection' => [
            'type' => 'custom_block',
            'headline' => 'Custom',
            'body' => 'Details here.',
            'image_url' => 'https://cdn.example.test/generic.jpg',
        ],
        'isPromptSite' => true,
        'imageFallbacks' => [],
    ])->render();

    expect($html)->toContain('https://cdn.example.test/generic.jpg')
        ->and($html)->toContain('lp-grid-2');
});