<?php

use Modules\AppWebsiteBuilder\Support\WebsiteStructurePlan;
use Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan;

test('scenario A preserves user requested pages and sections', function () {
    $payload = [
        'pages' => [
            [
                'name' => 'Home',
                'slug' => 'home',
                'description' => 'Main entry',
                'sections' => [
                    [
                        'name' => 'Hero Banner',
                        'type' => 'hero',
                        'description' => 'Top banner',
                        'order' => 1,
                        'source' => WebsiteStructurePlan::SOURCE_USER,
                    ],
                    [
                        'name' => 'Featured Products',
                        'type' => 'services',
                        'description' => 'Product grid',
                        'order' => 2,
                        'source' => WebsiteStructurePlan::SOURCE_USER,
                    ],
                ],
            ],
            [
                'name' => 'About Us',
                'slug' => 'about',
                'description' => 'Company story',
                'sections' => [
                    [
                        'name' => 'Our Story',
                        'type' => 'mission_vision',
                        'description' => 'History',
                        'order' => 1,
                        'source' => WebsiteStructurePlan::SOURCE_USER,
                    ],
                    [
                        'name' => 'Mission and Vision',
                        'type' => 'mission_vision',
                        'description' => 'Purpose',
                        'order' => 2,
                        'source' => WebsiteStructurePlan::SOURCE_USER,
                    ],
                ],
            ],
        ],
    ];

    $plan = WebsiteStructurePlan::normalizeFromAiPayload($payload);
    $keys = WebsiteStructurePlan::canonicalPageKeys($plan);

    expect($keys)->toContain(WebsiteWizardPagePlan::PAGE_HOME, WebsiteWizardPagePlan::PAGE_ABOUT);

    $home = collect($plan['pages'])->firstWhere('slug', 'home');
    $about = collect($plan['pages'])->firstWhere('slug', 'about');

    expect(count($home['sections']))->toBe(2)
        ->and($home['sections'][0]['type'])->toBe('hero')
        ->and($home['sections'][0]['source'])->toBe(WebsiteStructurePlan::SOURCE_USER)
        ->and($home['sections'][1]['type'])->toBe('services')
        ->and(count($about['sections']))->toBe(1)
        ->and($about['sections'][0]['type'])->toBe('mission_vision');
});

test('scenario B maps products page to services slug', function () {
    $payload = [
        'pages' => [
            [
                'name' => 'Home',
                'slug' => 'home',
                'sections' => [
                    ['name' => 'Hero', 'type' => 'hero', 'order' => 1, 'source' => WebsiteStructurePlan::SOURCE_AI],
                ],
            ],
            [
                'name' => 'Products',
                'slug' => 'products',
                'sections' => [
                    ['name' => 'Catalog', 'type' => 'details', 'order' => 1, 'source' => WebsiteStructurePlan::SOURCE_AI],
                ],
            ],
            [
                'name' => 'Contact Us',
                'slug' => 'contact-us',
                'sections' => [
                    ['name' => 'Form', 'type' => 'form', 'order' => 1, 'source' => WebsiteStructurePlan::SOURCE_AI],
                ],
            ],
        ],
    ];

    $plan = WebsiteStructurePlan::normalizeFromAiPayload($payload);
    $slugs = collect($plan['pages'])->pluck('slug')->all();

    expect($slugs)->toContain('home', 'services', 'contact');
});

test('scenario C maps testimonial sections to highlights on home', function () {
    $payload = [
        'pages' => [
            [
                'name' => 'Home',
                'slug' => 'home',
                'sections' => [
                    [
                        'name' => 'Hero Banner',
                        'type' => 'hero-banner',
                        'order' => 1,
                        'source' => WebsiteStructurePlan::SOURCE_USER,
                    ],
                    [
                        'name' => 'Testimonials',
                        'type' => 'testimonials',
                        'order' => 2,
                        'source' => WebsiteStructurePlan::SOURCE_USER,
                    ],
                ],
            ],
        ],
    ];

    $plan = WebsiteStructurePlan::normalizeFromAiPayload($payload);
    $types = collect($plan['pages'][0]['sections'])->pluck('type')->all();

    expect($types)->toBe(['hero', 'highlights']);
});

test('wizard detect preserves section counts from ai payload without padding', function () {
    $payload = [
        'pages' => [
            [
                'name' => 'Home',
                'slug' => 'home',
                'sections' => [
                    ['name' => 'Hero', 'type' => 'hero', 'order' => 1, 'source' => WebsiteStructurePlan::SOURCE_AI],
                ],
            ],
            [
                'name' => 'Contact',
                'slug' => 'contact',
                'sections' => [
                    ['name' => 'Form', 'type' => 'form', 'order' => 1, 'source' => WebsiteStructurePlan::SOURCE_AI],
                ],
            ],
        ],
    ];

    $plan = WebsiteStructurePlan::normalizeFromAiPayload($payload);
    $home = collect($plan['pages'])->firstWhere('slug', 'home');
    $contact = collect($plan['pages'])->firstWhere('slug', 'contact');

    expect(count($home['sections']))->toBe(1)
        ->and(count($contact['sections']))->toBe(1);
});

test('scenario D infers e-commerce home sections from minimal payload', function () {
    $payload = [
        'pages' => [
            [
                'name' => 'Home',
                'slug' => 'home',
                'sections' => [
                    ['name' => 'Hero', 'type' => 'hero', 'order' => 1, 'source' => WebsiteStructurePlan::SOURCE_AI],
                    ['name' => 'Shop', 'type' => 'services', 'order' => 2, 'source' => WebsiteStructurePlan::SOURCE_AI],
                    ['name' => 'Reviews', 'type' => 'highlights', 'order' => 3, 'source' => WebsiteStructurePlan::SOURCE_AI],
                ],
            ],
            [
                'name' => 'Contact',
                'slug' => 'contact',
                'sections' => [
                    ['name' => 'Reach us', 'type' => 'form', 'order' => 1, 'source' => WebsiteStructurePlan::SOURCE_AI],
                ],
            ],
        ],
    ];

    $plan = WebsiteStructurePlan::normalizeFromAiPayload($payload);

    expect(count($plan['pages']))->toBeGreaterThanOrEqual(2)
        ->and(WebsiteStructurePlan::canonicalPageKeys($plan))->toContain('contact');
});

test('invalid payload without pages throws', function () {
    WebsiteStructurePlan::normalizeFromAiPayload(['sections' => []]);
})->throws(RuntimeException::class);

test('fallback plan builds home-only when regex finds home', function () {
    $plan = WebsiteStructurePlan::fallbackFromRegexPages('Nova Shop', 'Clothing boutique online.', ['home']);

    expect(WebsiteStructurePlan::canonicalPageKeys($plan))->toBe([WebsiteWizardPagePlan::PAGE_HOME])
        ->and($plan['fallback'] ?? false)->toBeTrue();
});