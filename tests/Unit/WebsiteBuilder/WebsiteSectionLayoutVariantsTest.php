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