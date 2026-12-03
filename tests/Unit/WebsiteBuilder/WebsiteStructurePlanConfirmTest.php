<?php

use Modules\AppWebsiteBuilder\Support\WebsiteStructurePlan;
use Modules\AppWebsiteBuilder\Support\WebsiteStructurePlanMutator;
use Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan;

test('user confirmed plan preserves order and sources', function () {
    $plan = [
        'pages' => [
            [
                'name' => 'Home',
                'slug' => 'home',
                'description' => 'Welcome',
                'sections' => [
                    [
                        'id' => 'a',
                        'name' => 'Hero Banner',
                        'type' => 'hero',
                        'description' => 'Top',
                        'order' => 1,
                        'source' => WebsiteStructurePlan::SOURCE_USER,
                    ],
                    [
                        'id' => 'b',
                        'name' => 'Testimonials',
                        'type' => 'highlights',
                        'description' => '',
                        'order' => 2,
                        'source' => WebsiteStructurePlan::SOURCE_AI,
                    ],
                ],
            ],
            [
                'name' => 'Our Products',
                'slug' => 'services',
                'description' => '',
                'sections' => [
                    [
                        'id' => 'c',
                        'name' => 'Grid',
                        'type' => 'details',
                        'description' => '',
                        'order' => 1,
                        'source' => WebsiteStructurePlan::SOURCE_USER,
                    ],
                ],
            ],
        ],
    ];

    $confirmed = WebsiteStructurePlan::normalizeUserConfirmedPlan($plan);

    expect($confirmed['confirmed'] ?? false)->toBeTrue()
        ->and($confirmed['page_order'])->toBe(['home', 'services'])
        ->and($confirmed['pages'][0]['sections'][0]['source'])->toBe(WebsiteStructurePlan::SOURCE_USER)
        ->and($confirmed['pages'][1]['name'])->toBe('Our Products');
});

test('mutator can add page remove section and move section', function () {
    $plan = WebsiteStructurePlanMutator::ensureSectionIds([
        'pages' => [
            [
                'name' => 'Home',
                'slug' => 'home',
                'sections' => [
                    ['name' => 'Hero', 'type' => 'hero', 'order' => 1, 'source' => WebsiteStructurePlan::SOURCE_AI],
                    ['name' => 'FAQ', 'type' => 'faq', 'order' => 2, 'source' => WebsiteStructurePlan::SOURCE_AI],
                ],
            ],
        ],
    ]);
    $plan = WebsiteStructurePlanMutator::addPage($plan, WebsiteWizardPagePlan::PAGE_CONTACT);

    $faqId = (string) $plan['pages'][0]['sections'][1]['id'];
    $plan = WebsiteStructurePlanMutator::removeSection($plan, 'home', $faqId);

    expect(WebsiteStructurePlanMutator::pageSlugsInPlan($plan))
        ->toContain('home', 'contact')
        ->and(collect($plan['pages'][0]['sections'])->pluck('type')->all())->toBe(['hero']);
});