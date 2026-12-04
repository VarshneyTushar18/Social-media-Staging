<?php

use Illuminate\Support\Facades\View;
use Modules\AppWebsiteBuilder\Support\WebsiteSectionComposition;

test('prompt feature list uses editorial rows not square service cards', function () {
    $html = View::make('appwebsitebuilder::partials.landing.services', [
        'services' => [
            'headline' => 'What we do',
            'items' => [
                ['title' => 'Planning', 'description' => 'Step one', 'icon' => 'clipboard'],
                ['title' => 'Delivery', 'description' => 'Step two'],
            ],
        ],
        'layout' => ['services' => 'feature-list'],
        'isPromptSite' => true,
        'isSubpage' => false,
        'brand' => '#2563eb',
        'imageFallbacks' => [],
    ])->render();

    expect($html)->toContain('lp-services-layout-feature-list')
        ->and($html)->toContain('lp-service-feature-row')
        ->and($html)->not->toContain('lp-service-square-card');
});

test('prompt icon row uses inline rows not square cards', function () {
    $html = View::make('appwebsitebuilder::partials.landing.services', [
        'services' => [
            'items' => [['title' => 'Fast', 'description' => 'Quick', 'icon' => 'bolt']],
        ],
        'layout' => ['services' => 'icon-row'],
        'isPromptSite' => true,
        'isSubpage' => false,
        'brand' => '#2563eb',
        'imageFallbacks' => [],
    ])->render();

    expect($html)->toContain('lp-services-layout-icon-row')
        ->and($html)->toContain('lp-service-inline-row')
        ->and($html)->not->toContain('lp-service-square-card');
});

test('template site keeps legacy feature list card grid', function () {
    $html = View::make('appwebsitebuilder::partials.landing.services', [
        'services' => ['items' => [['title' => 'A', 'description' => 'B']]],
        'layout' => ['services' => 'feature-list'],
        'isPromptSite' => false,
        'isSubpage' => false,
        'brand' => '#2563eb',
        'imageFallbacks' => [],
    ])->render();

    expect($html)->not->toContain('lp-service-feature-row')
        ->and($html)->toContain('lp-service-square-card');
});

test('prompt list check highlights use checklist not icon card grid', function () {
    $html = View::make('appwebsitebuilder::partials.landing.highlights', [
        'highlights' => [
            'items' => [['title' => 'Licensed', 'description' => 'Fully certified team']],
        ],
        'layout' => ['highlights' => 'list-check'],
        'isPromptSite' => true,
        'siteName' => 'Acme',
        'brand' => '#2563eb',
        'imageFallbacks' => [],
    ])->render();

    expect($html)->toContain('lp-highlights-layout-list-check')
        ->and($html)->toContain('lp-highlight-check-item')
        ->and($html)->toContain('fa-check')
        ->and($html)->not->toContain('lp-service-square-card');
});

test('stat row shows supplied metric without inventing index numbers', function () {
    $html = View::make('appwebsitebuilder::partials.landing.highlights', [
        'highlights' => [
            'items' => [
                ['title' => 'Years active', 'description' => 'In business', 'value' => '15+'],
                ['title' => 'Trusted locally', 'description' => 'Neighborhood favorite'],
            ],
        ],
        'layout' => ['highlights' => 'stat-row'],
        'isPromptSite' => true,
        'siteName' => 'Acme',
        'brand' => '#2563eb',
        'imageFallbacks' => [],
    ])->render();

    expect($html)->toContain('15+')
        ->and($html)->not->toContain('>01<')
        ->and($html)->toContain('Trusted locally');
});

test('highlights separation flag after image card services', function () {
    $html = View::make('appwebsitebuilder::partials.landing.highlights', [
        'highlights' => ['items' => [['title' => 'Quality', 'description' => 'Always']]],
        'layout' => ['highlights' => 'icon-cards'],
        'isPromptSite' => true,
        'visualSeparateFromServices' => true,
        'siteName' => 'Acme',
        'brand' => '#2563eb',
        'imageFallbacks' => [],
    ])->render();

    expect($html)->toContain('lp-highlights-after-card-services')
        ->and($html)->toContain('lp-highlight-icon-card');
});

test('composition helper detects consecutive card grid pairing', function () {
    expect(WebsiteSectionComposition::shouldSeparateHighlightsFromServices('image-cards', 'icon-cards', true))->toBeTrue()
        ->and(WebsiteSectionComposition::shouldSeparateHighlightsFromServices('feature-list', 'list-check', true))->toBeFalse()
        ->and(WebsiteSectionComposition::shouldSeparateHighlightsFromServices('image-cards', 'icon-cards', false))->toBeFalse();
});

test('zigzag rows services use alternating bands not feature row icons', function () {
    $html = View::make('appwebsitebuilder::partials.landing.services', [
        'services' => [
            'headline' => 'Case studies',
            'items' => [
                ['title' => 'Build', 'description' => 'Full delivery', 'image_url' => 'https://cdn.example.test/a.jpg'],
                ['title' => 'Launch', 'description' => 'Go live', 'image_url' => 'https://cdn.example.test/b.jpg'],
            ],
        ],
        'layout' => ['services' => 'zigzag-rows'],
        'isPromptSite' => true,
        'isSubpage' => false,
        'brand' => '#2563eb',
        'imageFallbacks' => ['service' => ''],
        'designPhase3' => false,
    ])->render();

    expect($html)->toContain('lp-services-layout-zigzag-rows')
        ->and($html)->toContain('lp-service-zigzag-row')
        ->and($html)->toContain('lp-service-zigzag-row--reverse')
        ->and($html)->not->toContain('lp-service-feature-row')
        ->and($html)->not->toContain('fa-solid');
});

test('editorial rows services use large index labels not square cards', function () {
    $html = View::make('appwebsitebuilder::partials.landing.services', [
        'services' => [
            'items' => [
                ['title' => 'Strategy', 'description' => 'Planning layer'],
                ['title' => 'Execution', 'description' => 'Delivery layer'],
            ],
        ],
        'layout' => ['services' => 'editorial-rows'],
        'isPromptSite' => true,
        'isSubpage' => false,
        'brand' => '#1d4ed8',
        'imageFallbacks' => [],
        'designPhase3' => false,
    ])->render();

    expect($html)->toContain('lp-services-layout-editorial-rows')
        ->and($html)->toContain('lp-service-editorial-index')
        ->and($html)->toContain('01')
        ->and($html)->not->toContain('lp-service-square-card')
        ->and($html)->not->toContain('lp-grid-3');
});

test('invalid services layout falls back to image cards grid', function () {
    $html = View::make('appwebsitebuilder::partials.landing.services', [
        'services' => ['items' => [['title' => 'One', 'description' => 'A']]],
        'layout' => ['services' => 'unknown-layout'],
        'isPromptSite' => true,
        'isSubpage' => false,
        'brand' => '#2563eb',
        'imageFallbacks' => [],
        'designPhase3' => false,
    ])->render();

    expect($html)->toContain('lp-services-layout-image-cards')
        ->and($html)->toContain('lp-grid-3');
});

test('baseline allow list includes zigzag and editorial services layouts', function () {
    expect(\Modules\AppWebsiteBuilder\Support\WebsiteAiLayout::baselineAllowedVariants()['services'])
        ->toContain('zigzag-rows')
        ->and(\Modules\AppWebsiteBuilder\Support\WebsiteAiLayout::baselineAllowedVariants()['services'])
        ->toContain('editorial-rows');
});

test('design diversity prompt mentions new services layouts', function () {
    $addendum = \Modules\AppWebsiteBuilder\Support\WebsiteDesignDiversityPrompt::shellAddendum();

    expect($addendum)->toContain('zigzag-rows')
        ->and($addendum)->toContain('editorial-rows')
        ->and($addendum)->toContain('layout.services');
});

test('about asymmetric editorial uses unequal grid not symmetric split', function () {
    $html = View::make('appwebsitebuilder::partials.landing.about', [
        'about' => [
            'headline' => 'Our story',
            'body' => 'Longer editorial copy.',
            'image_url' => 'https://cdn.example.test/about.jpg',
        ],
        'layout' => ['about' => 'asymmetric-editorial'],
        'isPromptSite' => true,
        'content' => ['generation_mode' => 'prompt'],
        'siteName' => 'Acme',
        'imageFallbacks' => ['about' => ''],
        'sectionBackgroundClasses' => '',
    ])->render();

    expect($html)->toContain('lp-about-layout-asymmetric-editorial')
        ->and($html)->toContain('lp-about-asymmetric-grid')
        ->and($html)->not->toContain('lp-grid-2');
});

test('about full bleed renders panel without image fallback', function () {
    $html = View::make('appwebsitebuilder::partials.landing.about', [
        'about' => ['headline' => 'Mission', 'body' => 'Text only.'],
        'layout' => ['about' => 'full-bleed-image'],
        'isPromptSite' => true,
        'content' => ['generation_mode' => 'prompt'],
        'siteName' => 'Acme',
        'imageFallbacks' => [],
        'sectionBackgroundClasses' => '',
    ])->render();

    expect($html)->toContain('lp-about-layout-full-bleed-image')
        ->and($html)->toContain('Mission')
        ->and($html)->not->toContain('lp-about-fullbleed-img');
});

test('highlights mosaic uses feature tile not uniform icon card grid', function () {
    $html = View::make('appwebsitebuilder::partials.landing.highlights', [
        'highlights' => [
            'items' => [
                ['title' => 'Lead', 'description' => 'Big', 'icon' => 'star'],
                ['title' => 'Two', 'description' => 'Small'],
                ['title' => 'Three', 'description' => 'Small'],
            ],
        ],
        'layout' => ['highlights' => 'mosaic'],
        'isPromptSite' => true,
        'siteName' => 'Acme',
        'brand' => '#2563eb',
        'imageFallbacks' => [],
        'sectionBackgroundClasses' => '',
    ])->render();

    expect($html)->toContain('lp-highlights-layout-mosaic')
        ->and($html)->toContain('lp-highlight-mosaic-tile--feature')
        ->and($html)->not->toContain('lp-highlight-icon-card');
});

test('highlights quote wall uses item title only without invented attribution', function () {
    $html = View::make('appwebsitebuilder::partials.landing.highlights', [
        'highlights' => [
            'items' => [
                ['title' => 'Built for clarity', 'description' => 'Supporting line from AI copy.'],
            ],
        ],
        'layout' => ['highlights' => 'quote-wall'],
        'isPromptSite' => true,
        'siteName' => 'Acme',
        'brand' => '#1d4ed8',
        'imageFallbacks' => [],
        'sectionBackgroundClasses' => '',
    ])->render();

    expect($html)->toContain('lp-highlights-layout-quote-wall')
        ->and($html)->toContain('lp-highlight-quote-statement')
        ->and($html)->toContain('Built for clarity')
        ->and($html)->not->toContain('lp-highlight-icon-card')
        ->and($html)->not->toMatch('/—\s*[A-Z][a-z]+/');
});

test('faq side by side uses two column intro and simple answers', function () {
    $html = View::make('appwebsitebuilder::partials.landing.faq', [
        'faq' => [
            'headline' => 'Help',
            'subheadline' => 'Answers',
            'items' => [['question' => 'Q1', 'answer' => 'A1']],
        ],
        'layout' => ['faq' => 'side-by-side'],
        'isPromptSite' => true,
        'brand' => '#2563eb',
        'sectionBackgroundClasses' => '',
    ])->render();

    expect($html)->toContain('lp-faq-layout-side-by-side')
        ->and($html)->toContain('lp-faq-sidebyside')
        ->and($html)->toContain('Q1')
        ->and($html)->not->toContain('fa-chevron-down');
});

test('faq sticky toc links use question text only', function () {
    $html = View::make('appwebsitebuilder::partials.landing.faq', [
        'faq' => [
            'items' => [
                ['question' => 'Shipping time?', 'answer' => '3 days'],
                ['question' => 'Returns?', 'answer' => '30 days'],
            ],
        ],
        'layout' => ['faq' => 'sticky-toc'],
        'isPromptSite' => true,
        'brand' => '#2563eb',
        'sectionBackgroundClasses' => '',
    ])->render();

    expect($html)->toContain('lp-faq-layout-sticky-toc')
        ->and($html)->toContain('href="#faq-item-0"')
        ->and($html)->toContain('Shipping time?')
        ->and($html)->toContain('id="faq-item-1"');
});

test('contact split immersive renders visual and detail columns', function () {
    $html = View::make('appwebsitebuilder::partials.landing.contact', [
        'contact' => [
            'headline' => 'Talk to us',
            'body' => 'We reply fast.',
            'email_placeholder' => 'hello@example.test',
        ],
        'layout' => ['contact' => 'split-immersive'],
        'isPromptSite' => true,
        'brand' => '#1d4ed8',
        'contactPageHref' => '#contact',
        'sectionBackgroundClasses' => '',
    ])->render();

    expect($html)->toContain('lp-contact-layout-split-immersive')
        ->and($html)->toContain('lp-contact-split-immersive-visual')
        ->and($html)->toContain('hello@example.test')
        ->and($html)->toContain('href="#contact"');
});

test('contact editorial uses border groups not gradient panel', function () {
    $html = View::make('appwebsitebuilder::partials.landing.contact', [
        'contact' => [
            'headline' => 'Reach out',
            'body' => 'Hours weekdays.',
            'phone_placeholder' => '+1 555 0100',
        ],
        'layout' => ['contact' => 'editorial-contact'],
        'isPromptSite' => true,
        'brand' => '#2563eb',
        'contactPageHref' => '#contact',
        'sectionBackgroundClasses' => '',
    ])->render();

    expect($html)->toContain('lp-contact-layout-editorial-contact')
        ->and($html)->toContain('lp-contact-editorial-groups')
        ->and($html)->not->toContain('lp-contact-gradient-panel');
});

test('baseline allow list includes new faq and contact layouts', function () {
    $baseline = \Modules\AppWebsiteBuilder\Support\WebsiteAiLayout::baselineAllowedVariants();

    expect($baseline['faq'])->toContain('side-by-side')
        ->and($baseline['faq'])->toContain('sticky-toc')
        ->and($baseline['contact'])->toContain('split-immersive')
        ->and($baseline['contact'])->toContain('editorial-contact');
});

test('design diversity prompt mentions new faq and contact layouts', function () {
    $addendum = \Modules\AppWebsiteBuilder\Support\WebsiteDesignDiversityPrompt::shellAddendum();

    expect($addendum)->toContain('side-by-side')
        ->and($addendum)->toContain('sticky-toc')
        ->and($addendum)->toContain('split-immersive')
        ->and($addendum)->toContain('editorial-contact');
});

test('baseline allow list includes structural navigation layouts', function () {
    $baseline = \Modules\AppWebsiteBuilder\Support\WebsiteAiLayout::baselineAllowedVariants();

    expect($baseline['nav'])->toContain('centered-logo')
        ->and($baseline['nav'])->toContain('editorial-asymmetric')
        ->and($baseline['nav'])->toContain('cta-forward')
        ->and($baseline['nav'])->toContain('overlay-hero')
        ->and($baseline['nav'])->toContain('dark');
});

test('design diversity prompt mentions structural navigation layouts', function () {
    $addendum = \Modules\AppWebsiteBuilder\Support\WebsiteDesignDiversityPrompt::shellAddendum();

    expect($addendum)->toContain('centered-logo')
        ->and($addendum)->toContain('overlay-hero')
        ->and($addendum)->toContain('layout.nav');
});

test('legacy faq accordion unchanged', function () {
    $html = View::make('appwebsitebuilder::partials.landing.faq', [
        'faq' => ['items' => [['question' => 'Q', 'answer' => 'A']]],
        'layout' => ['faq' => 'accordion'],
        'isPromptSite' => true,
        'brand' => '#2563eb',
        'sectionBackgroundClasses' => '',
    ])->render();

    expect($html)->toContain('fa-chevron-down')
        ->and($html)->not->toContain('lp-faq-sidebyside');
});

test('legacy about split unchanged for prompt sites', function () {
    $html = View::make('appwebsitebuilder::partials.landing.about', [
        'about' => ['headline' => 'About', 'body' => 'Body'],
        'layout' => ['about' => 'split'],
        'isPromptSite' => true,
        'content' => ['generation_mode' => 'prompt'],
        'siteName' => 'Acme',
        'imageFallbacks' => [],
        'sectionBackgroundClasses' => '',
    ])->render();

    expect($html)->toContain('lp-grid-2');
});