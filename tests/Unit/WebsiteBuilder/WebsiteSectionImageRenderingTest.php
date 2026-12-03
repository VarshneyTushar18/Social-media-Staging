<?php

use Illuminate\Support\Facades\View;
use Modules\AppWebsiteBuilder\Support\WebsiteLandingAssets;
use Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan;

test('highlights partial renders section image when url is present', function () {
    $html = View::make('appwebsitebuilder::partials.landing.highlights', [
        'highlights' => [
            'headline' => 'Why us',
            'image_url' => 'https://cdn.example.test/highlights.jpg',
            'items' => [['title' => 'Fast', 'description' => 'Quick turnarounds']],
        ],
        'layout' => ['highlights' => 'icon-cards'],
        'siteName' => 'Acme',
        'brand' => '#2563eb',
        'imageFallbacks' => [],
    ])->render();

    expect($html)->toContain('https://cdn.example.test/highlights.jpg')
        ->and($html)->toMatch('/<img[^>]+src="https:\/\/cdn\.example\.test\/highlights\.jpg"/');
});

test('highlights partial omits img tag when url is missing', function () {
    $html = View::make('appwebsitebuilder::partials.landing.highlights', [
        'highlights' => ['headline' => 'Why us', 'items' => []],
        'layout' => ['highlights' => 'icon-cards'],
        'siteName' => 'Acme',
        'brand' => '#2563eb',
        'imageFallbacks' => [],
    ])->render();

    expect($html)->not->toContain('<img');
});

test('mission vision partial renders structured section image', function () {
    $html = View::make('appwebsitebuilder::partials.landing.pages.about-mission-vision', [
        'structuredSection' => [
            'type' => 'mission_vision',
            'body' => "Our mission is quality.\n\nOur vision is growth.",
            'image_url' => 'https://cdn.example.test/mission.jpg',
        ],
        'content' => ['tagline' => 'We deliver'],
        'imageFallbacks' => [],
    ])->render();

    expect($html)->toContain('https://cdn.example.test/mission.jpg');
});

test('services partial renders section image for icon row layout', function () {
    $html = View::make('appwebsitebuilder::partials.landing.services', [
        'services' => [
            'headline' => 'Our services',
            'image_url' => 'https://cdn.example.test/services-banner.jpg',
            'items' => [['title' => 'Consulting', 'description' => 'Advice']],
        ],
        'layout' => ['services' => 'icon-row'],
        'isSubpage' => false,
        'brand' => '#2563eb',
        'imageFallbacks' => [],
    ])->render();

    expect($html)->toContain('https://cdn.example.test/services-banner.jpg');
});

test('services partial shows section banner on prompt sites even when item images exist in image cards layout', function () {
    $html = View::make('appwebsitebuilder::partials.landing.services', [
        'services' => [
            'headline' => 'Our services',
            'image_url' => 'https://cdn.example.test/services-banner.jpg',
            'items' => [
                ['title' => 'Consulting', 'description' => 'Advice', 'image_url' => 'https://cdn.example.test/item.jpg'],
            ],
        ],
        'layout' => ['services' => 'image-cards'],
        'isPromptSite' => true,
        'isSubpage' => false,
        'brand' => '#2563eb',
        'imageFallbacks' => [],
    ])->render();

    expect($html)->toContain('https://cdn.example.test/item.jpg')
        ->and($html)->toContain('https://cdn.example.test/services-banner.jpg');
});

test('contact form partial renders structured section image', function () {
    $html = View::make('appwebsitebuilder::partials.landing.pages.contact-form', [
        'structuredSection' => [
            'type' => 'form',
            'image_url' => 'https://cdn.example.test/contact-form.jpg',
        ],
        'content' => [],
        'brand' => '#2563eb',
        'imageFallbacks' => [],
    ])->render();

    expect($html)->toContain('https://cdn.example.test/contact-form.jpg');
});

test('generic section renders optional image beside copy', function () {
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

test('clearHeroSectionFeatureImage removes structured home hero feature when background exists', function () {
    $content = [
        'structure_driven' => true,
        'hero_image_url' => 'https://cdn.example.test/hero-bg.jpg',
        'structured_sections' => [
            WebsiteWizardPagePlan::PAGE_HOME => [
                ['type' => 'hero', 'image_url' => 'https://cdn.example.test/hero-bg.jpg'],
            ],
        ],
        'sections' => [
            ['type' => 'hero', 'image_url' => 'https://cdn.example.test/hero-bg.jpg'],
        ],
    ];

    $cleared = WebsiteLandingAssets::clearHeroSectionFeatureImage($content);

    expect(data_get($cleared, 'sections.0.image_url'))->toBeNull()
        ->and(data_get($cleared, 'structured_sections.home.0.image_url'))->toBeNull()
        ->and($cleared['hero_image_url'])->toBe('https://cdn.example.test/hero-bg.jpg');
});