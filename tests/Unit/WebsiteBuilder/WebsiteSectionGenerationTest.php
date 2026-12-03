<?php

use Illuminate\Validation\ValidationException;
use Modules\AppWebsiteBuilder\Models\WebsiteSite;
use Modules\AppWebsiteBuilder\Support\WebsiteSectionContentSchemas;
use Modules\AppWebsiteBuilder\Support\WebsiteSectionPublishGuard;
use Modules\AppWebsiteBuilder\Support\WebsiteSectionSlots;
use Modules\AppWebsiteBuilder\Support\WebsiteStructurePlan;
use Modules\AppWebsiteBuilder\Support\WebsiteStructuredSiteAssembler;
use Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan;

test('slot identity distinguishes multiple generic sections', function () {
    $slotA = WebsiteSectionContentSchemas::sectionSlotKey('home', 'generic', 2);
    $slotB = WebsiteSectionContentSchemas::sectionSlotKey('home', 'generic', 3);

    $content = [
        'structure_driven' => true,
        'structure_plan' => [
            'pages' => [[
                'slug' => 'home',
                'name' => 'Home',
                'sections' => [
                    ['type' => 'generic', 'order' => 2, 'name' => 'Block A', 'structure_slot' => $slotA],
                    ['type' => 'generic', 'order' => 3, 'name' => 'Block B', 'structure_slot' => $slotB],
                ],
            ]],
        ],
        'structured_sections' => [
            'home' => [
                ['type' => 'generic', 'structure_slot' => $slotA, 'generation_status' => 'completed', 'headline' => 'A'],
                ['type' => 'generic', 'structure_slot' => $slotB, 'generation_status' => 'completed', 'headline' => 'B'],
            ],
        ],
        'completed_section_slots' => [
            $slotA => ['type' => 'generic', 'structure_slot' => $slotA, 'generation_status' => 'completed', 'headline' => 'A'],
            $slotB => ['type' => 'generic', 'structure_slot' => $slotB, 'generation_status' => 'completed', 'headline' => 'B'],
        ],
    ];

    expect(WebsiteSectionSlots::completedPayloadForSlot($content, $slotA)['headline'] ?? null)->toBe('A')
        ->and(WebsiteSectionSlots::completedPayloadForSlot($content, $slotB)['headline'] ?? null)->toBe('B');
});

test('assembler preserves failed sections in plan but omits them from render slot order', function () {
    $plan = WebsiteStructurePlan::normalizeFromAiPayload([
        'pages' => [[
            'name' => 'Home',
            'slug' => 'home',
            'sections' => [
                ['name' => 'Hero', 'type' => 'hero', 'order' => 1, 'source' => 'user_requested'],
                ['name' => 'About', 'type' => 'about', 'order' => 2, 'source' => 'user_requested'],
                ['name' => 'FAQ', 'type' => 'faq', 'order' => 3, 'source' => 'user_requested'],
            ],
        ]],
    ]);

    $plan['pages'][0]['sections'][2]['generation_status'] = 'failed';
    $plan['pages'][0]['sections'][2]['generation_error'] = 'Timeout';

    $content = [
        'structured_sections' => [
            'home' => [
                ['type' => 'hero', 'generation_status' => 'completed', 'structure_slot' => 'home:hero:1'],
                ['type' => 'about', 'generation_status' => 'completed', 'structure_slot' => 'home:about:2'],
            ],
        ],
        'completed_section_slots' => [
            'home:hero:1' => ['type' => 'hero', 'generation_status' => 'completed', 'structure_slot' => 'home:hero:1'],
            'home:about:2' => ['type' => 'about', 'generation_status' => 'completed', 'structure_slot' => 'home:about:2'],
        ],
        'structure_plan' => $plan,
    ];

    $final = WebsiteStructuredSiteAssembler::finalizeMultiPage($content, $plan, ['home']);

    expect($final['page_section_orders']['home'])->toBe(['hero', 'about'])
        ->and($final['page_section_slot_orders']['home'])->toBe(['home:hero:1', 'home:about:2'])
        ->and($final['structure_plan']['pages'][0]['sections'][2]['generation_status'])->toBe('failed')
        ->and($final['section_generation_status'])->toBe('partial')
        ->and(WebsiteSectionSlots::incompleteRequiredSlots($final))->toContain('home:faq:3');
});

test('reassembly is idempotent for unchanged content', function () {
    $plan = WebsiteStructurePlan::normalizeFromAiPayload([
        'pages' => [[
            'name' => 'Home',
            'slug' => 'home',
            'sections' => [
                ['name' => 'Hero', 'type' => 'hero', 'order' => 1, 'source' => 'user_requested'],
            ],
        ]],
    ]);

    $content = [
        'structured_sections' => [
            'home' => [['type' => 'hero', 'generation_status' => 'completed', 'structure_slot' => 'home:hero:1']],
        ],
        'completed_section_slots' => [
            'home:hero:1' => ['type' => 'hero', 'generation_status' => 'completed', 'structure_slot' => 'home:hero:1'],
        ],
    ];

    $once = WebsiteStructuredSiteAssembler::finalizeMultiPage($content, $plan, ['home']);
    $twice = WebsiteStructuredSiteAssembler::finalizeMultiPage($once, $once['structure_plan'], ['home']);

    expect($once['page_section_slot_orders'])->toBe($twice['page_section_slot_orders'])
        ->and($once['section_generation_status'])->toBe($twice['section_generation_status']);
});

test('upsert by slot prevents generic overwrite', function () {
    $a = ['type' => 'generic', 'structure_slot' => 'home:generic:1', 'headline' => 'One', 'generation_status' => 'completed'];
    $b = ['type' => 'generic', 'structure_slot' => 'home:generic:2', 'headline' => 'Two', 'generation_status' => 'completed'];

  $merged = WebsiteSectionSlots::upsertSectionBySlot([$a], $b);

    expect(count($merged))->toBe(2)
        ->and(collect($merged)->pluck('headline')->all())->toBe(['One', 'Two']);
});

test('publish guard blocks structure-driven sites with incomplete sections', function () {
    $site = new WebsiteSite([
        'generated_content' => [
            'structure_driven' => true,
            'structure_plan' => ['pages' => [[
                'slug' => 'home',
                'sections' => [
                    ['type' => 'hero', 'order' => 1, 'generation_status' => 'failed', 'structure_slot' => 'home:hero:1'],
                ],
            ]]],
            'structured_sections' => ['home' => []],
            'section_generation_status' => 'partial',
        ],
    ]);

    WebsiteSectionSlots::manifest($site->generated_content);

    expect(fn () => WebsiteSectionPublishGuard::assertCanPublish($site))->toThrow(ValidationException::class);
});

test('publish guard allows legacy prompt sites without section metadata', function () {
    $site = new WebsiteSite([
        'generation_mode' => 'prompt',
        'generated_content' => [
            'generation_mode' => 'prompt',
            'sections' => [['type' => 'hero']],
        ],
    ]);

    WebsiteSectionPublishGuard::assertCanPublish($site);

    expect(true)->toBeTrue();
});

test('legacy slot matching without structure_slot metadata', function () {
    $content = [
        'structure_driven' => true,
        'structure_plan' => [
            'pages' => [[
                'slug' => WebsiteWizardPagePlan::PAGE_HOME,
                'sections' => [
                    ['type' => 'about', 'order' => 1, 'structure_slot' => 'home:about:1'],
                ],
            ]],
        ],
        'structured_sections' => [
            'home' => [
                ['type' => 'about', 'generation_status' => 'completed', 'headline' => 'Legacy'],
            ],
        ],
    ];

    expect(WebsiteSectionSlots::completedPayloadForSlot($content, 'home:about:1')['headline'] ?? null)->toBe('Legacy');
});