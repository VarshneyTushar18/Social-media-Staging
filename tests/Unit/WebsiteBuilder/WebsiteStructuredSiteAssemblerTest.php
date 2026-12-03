<?php

use Modules\AppWebsiteBuilder\Support\WebsiteStructurePlan;
use Modules\AppWebsiteBuilder\Support\WebsiteStructuredSiteAssembler;
use Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan;

test('assembler honors structure plan without extra home sections', function () {
    $plan = WebsiteStructurePlan::normalizeFromAiPayload([
        'pages' => [
            [
                'name' => 'Home',
                'slug' => 'home',
                'sections' => [
                    ['name' => 'Hero', 'type' => 'hero', 'order' => 1, 'source' => 'user_requested'],
                    ['name' => 'Products', 'type' => 'services', 'order' => 2, 'source' => 'user_requested'],
                    ['name' => 'Testimonials', 'type' => 'highlights', 'order' => 3, 'source' => 'user_requested'],
                ],
            ],
            [
                'name' => 'About',
                'slug' => 'about',
                'sections' => [
                    ['name' => 'Story', 'type' => 'mission_vision', 'order' => 1, 'source' => 'user_requested'],
                ],
            ],
        ],
    ]);

    $content = [
        'site_name' => 'Nova Shop',
        'tagline' => 'Quality apparel',
        'brand_primary' => '#3366ff',
        'layout_config' => ['skin' => 'modern', 'sections' => []],
        'structured_sections' => [
            'home' => [
                ['type' => 'hero', 'headline' => 'Welcome', 'generation_status' => 'completed', 'structure_slot' => 'home:hero:1'],
                ['type' => 'services', 'headline' => 'Featured', 'generation_status' => 'completed', 'structure_slot' => 'home:services:2'],
                ['type' => 'highlights', 'headline' => 'Loved by shoppers', 'generation_status' => 'completed', 'structure_slot' => 'home:highlights:3'],
            ],
            'about' => [
                ['type' => 'mission_vision', 'headline' => 'Our story', 'generation_status' => 'completed', 'structure_slot' => 'about:mission_vision:1'],
            ],
        ],
        'completed_section_slots' => [
            'home:hero:1' => ['type' => 'hero', 'generation_status' => 'completed', 'structure_slot' => 'home:hero:1'],
            'home:services:2' => ['type' => 'services', 'generation_status' => 'completed', 'structure_slot' => 'home:services:2'],
            'home:highlights:3' => ['type' => 'highlights', 'generation_status' => 'completed', 'structure_slot' => 'home:highlights:3'],
            'about:mission_vision:1' => ['type' => 'mission_vision', 'generation_status' => 'completed', 'structure_slot' => 'about:mission_vision:1'],
        ],
    ];

    $final = WebsiteStructuredSiteAssembler::finalizeMultiPage(
        $content,
        $plan,
        ['home', 'about'],
    );

    expect($final['structure_driven'])->toBeTrue()
        ->and($final['body_section_order'])->toBe(['services', 'highlights'])
        ->and($final['page_section_orders']['home'])->toBe(['hero', 'services', 'highlights'])
        ->and($final['page_section_orders']['about'])->toBe(['mission_vision'])
        ->and(collect($final['sections'])->pluck('type')->all())->toBe(['hero', 'services', 'highlights']);
});

test('assembler does not include unplanned section types on home', function () {
    $plan = WebsiteStructurePlan::normalizeFromAiPayload([
        'pages' => [
            [
                'name' => 'Home',
                'slug' => 'home',
                'sections' => [
                    ['name' => 'Hero', 'type' => 'hero', 'order' => 1, 'source' => 'ai_suggested'],
                ],
            ],
        ],
    ]);

    $content = [
        'structured_sections' => [
            'home' => [
                ['type' => 'hero', 'headline' => 'Hi', 'generation_status' => 'completed'],
                ['type' => 'faq', 'headline' => 'Should not render', 'generation_status' => 'completed'],
            ],
        ],
    ];

    $final = WebsiteStructuredSiteAssembler::finalizeMultiPage($content, $plan, ['home']);

    expect($final['page_section_orders']['home'])->toBe(['hero'])
        ->and($final['body_section_order'])->toBe([]);
});

test('three page ecommerce structure keeps services page sections separate', function () {
    $plan = WebsiteStructurePlan::normalizeFromAiPayload([
        'pages' => [
            [
                'name' => 'Home',
                'slug' => 'home',
                'sections' => [
                    ['name' => 'Hero', 'type' => 'hero', 'order' => 1, 'source' => 'ai_suggested'],
                ],
            ],
            [
                'name' => 'Products',
                'slug' => 'services',
                'sections' => [
                    ['name' => 'Categories', 'type' => 'details', 'order' => 1, 'source' => 'ai_suggested'],
                    ['name' => 'Grid', 'type' => 'process', 'order' => 2, 'source' => 'ai_suggested'],
                ],
            ],
            [
                'name' => 'Contact',
                'slug' => 'contact',
                'sections' => [
                    ['name' => 'Form', 'type' => 'form', 'order' => 1, 'source' => 'ai_suggested'],
                ],
            ],
        ],
    ]);

    $content = [
        'structured_sections' => [
            'home' => [['type' => 'hero', 'headline' => 'Shop', 'generation_status' => 'completed', 'structure_slot' => 'home:hero:1']],
            'services' => [
                ['type' => 'details', 'headline' => 'Categories', 'generation_status' => 'completed', 'structure_slot' => 'services:details:1'],
                ['type' => 'process', 'headline' => 'Grid', 'generation_status' => 'completed', 'structure_slot' => 'services:process:2'],
            ],
            'contact' => [['type' => 'form', 'headline' => 'Reach us', 'generation_status' => 'completed', 'structure_slot' => 'contact:form:1']],
        ],
        'completed_section_slots' => [
            'home:hero:1' => ['type' => 'hero', 'generation_status' => 'completed', 'structure_slot' => 'home:hero:1'],
            'services:details:1' => ['type' => 'details', 'generation_status' => 'completed', 'structure_slot' => 'services:details:1'],
            'services:process:2' => ['type' => 'process', 'generation_status' => 'completed', 'structure_slot' => 'services:process:2'],
            'contact:form:1' => ['type' => 'form', 'generation_status' => 'completed', 'structure_slot' => 'contact:form:1'],
        ],
    ];

    $final = WebsiteStructuredSiteAssembler::finalizeMultiPage(
        $content,
        $plan,
        [WebsiteWizardPagePlan::PAGE_HOME, WebsiteWizardPagePlan::PAGE_SERVICES, WebsiteWizardPagePlan::PAGE_CONTACT],
    );

    expect($final['requested_pages'])->toContain('home', 'services', 'contact')
        ->and($final['page_section_orders']['services'])->toBe(['details', 'process']);
});