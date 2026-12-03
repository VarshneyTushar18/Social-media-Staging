<?php

use Illuminate\Validation\ValidationException;
use Modules\AppWebsiteBuilder\Models\WebsiteSite;
use Modules\AppWebsiteBuilder\Support\WebsiteSectionDuplicateGuard;
use Modules\AppWebsiteBuilder\Support\WebsiteSectionPublishGuard;
use Modules\AppWebsiteBuilder\Support\WebsiteSectionSlots;
use Modules\AppWebsiteBuilder\Support\WebsiteStructurePlan;
use Modules\AppWebsiteBuilder\Support\WebsiteStructuredSiteAssembler;
use Modules\AppWebsiteBuilder\Support\WebsiteSubpageLayout;
use Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan;

function duplicateGuardSampleContent(array $overrides = []): array
{
    $longBody = str_repeat('We deliver unique workshop programs for regional manufacturing partners. ', 4);

    return array_replace_recursive([
        'structure_driven' => true,
        'site_name' => 'Acme Labs',
        'tagline' => 'Innovation on demand',
        'structure_plan' => [
            'pages' => [
                [
                    'slug' => 'home',
                    'name' => 'Home',
                    'sections' => [
                        ['type' => 'hero', 'order' => 1, 'structure_slot' => 'home:hero:1', 'generation_status' => 'completed'],
                        ['type' => 'services', 'order' => 2, 'structure_slot' => 'home:services:2', 'generation_status' => 'completed'],
                        ['type' => 'generic', 'order' => 3, 'structure_slot' => 'home:generic:3', 'generation_status' => 'completed'],
                        ['type' => 'generic', 'order' => 4, 'structure_slot' => 'home:generic:4', 'generation_status' => 'completed'],
                    ],
                ],
                [
                    'slug' => 'about',
                    'name' => 'About',
                    'description' => 'Meet the team behind Acme Labs.',
                    'sections' => [
                        ['type' => 'mission_vision', 'order' => 1, 'structure_slot' => 'about:mission_vision:1', 'generation_status' => 'completed'],
                    ],
                ],
            ],
        ],
        'structured_sections' => [
            'home' => [
                ['type' => 'hero', 'structure_slot' => 'home:hero:1', 'generation_status' => 'completed', 'headline' => 'Welcome'],
                ['type' => 'services', 'structure_slot' => 'home:services:2', 'generation_status' => 'completed', 'headline' => 'Services A', 'body' => $longBody.' Alpha track.'],
                ['type' => 'generic', 'structure_slot' => 'home:generic:3', 'generation_status' => 'completed', 'headline' => 'Block one', 'body' => $longBody.' One.'],
                ['type' => 'generic', 'structure_slot' => 'home:generic:4', 'generation_status' => 'completed', 'headline' => 'Block two', 'body' => $longBody.' Two.'],
            ],
            'about' => [
                ['type' => 'mission_vision', 'structure_slot' => 'about:mission_vision:1', 'generation_status' => 'completed', 'headline' => 'Our mission', 'body' => $longBody.' Mission only.'],
            ],
        ],
        'completed_section_slots' => [
            'home:hero:1' => ['type' => 'hero', 'structure_slot' => 'home:hero:1', 'generation_status' => 'completed', 'headline' => 'Welcome'],
            'home:services:2' => ['type' => 'services', 'structure_slot' => 'home:services:2', 'generation_status' => 'completed', 'headline' => 'Services A', 'body' => $longBody.' Alpha track.'],
            'home:generic:3' => ['type' => 'generic', 'structure_slot' => 'home:generic:3', 'generation_status' => 'completed', 'headline' => 'Block one', 'body' => $longBody.' One.'],
            'home:generic:4' => ['type' => 'generic', 'structure_slot' => 'home:generic:4', 'generation_status' => 'completed', 'headline' => 'Block two', 'body' => $longBody.' Two.'],
            'about:mission_vision:1' => ['type' => 'mission_vision', 'structure_slot' => 'about:mission_vision:1', 'generation_status' => 'completed', 'headline' => 'Our mission', 'body' => $longBody.' Mission only.'],
        ],
        'section_generation_status' => 'completed',
    ], $overrides);
}

test('duplicate services slots sharing payload are detected', function () {
    $long = str_repeat('Identical service catalog copy for duplicate detection. ', 5);
    $content = duplicateGuardSampleContent();
    $content['completed_section_slots']['home:services:5'] = $content['completed_section_slots']['home:services:2'];
    $content['structure_plan']['pages'][0]['sections'][] = [
        'type' => 'services',
        'order' => 5,
        'structure_slot' => 'home:services:5',
        'generation_status' => 'completed',
    ];
    $content['page_section_slot_orders'] = [
        'home' => ['home:hero:1', 'home:services:2', 'home:services:5', 'home:generic:3', 'home:generic:4'],
    ];

    $issues = WebsiteSectionDuplicateGuard::collectIssues($content);

    expect(collect($issues)->pluck('code')->contains('shared_payload'))->toBeTrue();
});

test('two services slots with different payloads are allowed', function () {
    $long = str_repeat('Distinct offering descriptions for each services slot. ', 5);
    $content = duplicateGuardSampleContent();
    $content['completed_section_slots']['home:services:5'] = [
        'type' => 'services',
        'structure_slot' => 'home:services:5',
        'generation_status' => 'completed',
        'headline' => 'Services B',
        'body' => $long.' Beta track.',
    ];
    $content['page_section_slot_orders'] = ['home' => ['home:services:2', 'home:services:5']];

    $issues = collect(WebsiteSectionDuplicateGuard::collectIssues($content))
        ->whereIn('code', ['duplicate_content', 'shared_payload'])
        ->all();

    expect($issues)->toBeEmpty();
});

test('multiple generic sections on home stay distinct', function () {
    $content = duplicateGuardSampleContent();
    $content['page_section_slot_orders'] = ['home' => ['home:generic:3', 'home:generic:4']];

    $issues = collect(WebsiteSectionDuplicateGuard::collectIssues($content))
        ->where('code', 'duplicate_content')
        ->all();

    expect($issues)->toBeEmpty()
        ->and(count($content['completed_section_slots']))->toBeGreaterThanOrEqual(4);
});

test('confirmed plan rejects duplicate slot ids on a page', function () {
    expect(fn () => WebsiteSectionDuplicateGuard::assertUniqueSlotsOnPage([
        ['structure_slot' => 'home:generic:2', 'type' => 'generic', 'order' => 2],
        ['structure_slot' => 'home:generic:2', 'type' => 'generic', 'order' => 2],
    ], 'Home'))->toThrow(RuntimeException::class);
});

test('assembler dedupes duplicate slot order entries', function () {
    $plan = WebsiteStructurePlan::normalizeFromAiPayload([
        'pages' => [[
            'name' => 'Home',
            'slug' => 'home',
            'sections' => [
                ['name' => 'Hero', 'type' => 'hero', 'order' => 1, 'source' => 'user_requested'],
                ['name' => 'About', 'type' => 'about', 'order' => 2, 'source' => 'user_requested'],
            ],
        ]],
    ]);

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
        'page_section_slot_orders' => ['home' => ['home:hero:1', 'home:hero:1', 'home:about:2']],
    ];

    $final = WebsiteStructuredSiteAssembler::finalizeMultiPage($content, $plan, ['home']);

    expect($final['page_section_slot_orders']['home'])->toBe(['home:hero:1', 'home:about:2']);
});

test('assembly idempotent with duplicate guard path', function () {
    $content = duplicateGuardSampleContent();
    $plan = $content['structure_plan'];

    $once = WebsiteStructuredSiteAssembler::finalizeMultiPage($content, $plan, ['home', 'about']);
    $twice = WebsiteStructuredSiteAssembler::finalizeMultiPage($once, $once['structure_plan'], ['home', 'about']);

    expect($once['page_section_slot_orders'])->toBe($twice['page_section_slot_orders']);
});

test('structure-driven about intro does not repeat first body section', function () {
    $long = str_repeat('Mission body copy that should only appear once on the page. ', 5);
    $content = duplicateGuardSampleContent();
    $content = WebsiteStructuredSiteAssembler::finalizeMultiPage(
        $content,
        $content['structure_plan'],
        ['home', 'about'],
    );

    $intro = WebsiteSubpageLayout::pageIntro(WebsiteWizardPagePlan::PAGE_ABOUT, $content, 'Acme Labs');
    $body = WebsiteSectionSlots::completedPayloadForSlot($content, 'about:mission_vision:1');

    expect($intro['subheadline'])->not->toBe($body['body'] ?? '')
        ->and($intro['headline'])->toBe('About')
        ->and($intro['subheadline'])->toContain('Meet the team');
});

test('publish blocked when unresolved duplicate content exists', function () {
    $long = str_repeat('Exact duplicate section body for publish guard test case. ', 5);
    $payload = [
        'type' => 'generic',
        'structure_slot' => 'home:generic:3',
        'generation_status' => 'completed',
        'headline' => 'Duplicate block headline',
        'body' => $long,
    ];

    $content = duplicateGuardSampleContent();
    $content['completed_section_slots']['home:generic:3'] = $payload;
    $content['completed_section_slots']['home:generic:4'] = array_replace($payload, [
        'structure_slot' => 'home:generic:4',
    ]);
    $content['structured_sections']['home'][2] = $content['completed_section_slots']['home:generic:3'];
    $content['structured_sections']['home'][3] = $content['completed_section_slots']['home:generic:4'];

    $final = WebsiteStructuredSiteAssembler::finalizeMultiPage(
        $content,
        $content['structure_plan'],
        ['home', 'about'],
    );

    $site = new WebsiteSite(['generated_content' => $final]);

    expect(collect(WebsiteSectionDuplicateGuard::collectIssues($final))->pluck('code')->contains('duplicate_content'))->toBeTrue()
        ->and(fn () => WebsiteSectionPublishGuard::assertCanPublish($site))->toThrow(ValidationException::class);
});

test('publish allowed when sections are legitimately different', function () {
    $content = duplicateGuardSampleContent();
    $site = new WebsiteSite(['generated_content' => WebsiteStructuredSiteAssembler::finalizeMultiPage(
        $content,
        $content['structure_plan'],
        ['home', 'about'],
    )]);

    WebsiteSectionPublishGuard::assertCanPublish($site);

    expect(true)->toBeTrue();
});

test('legacy template site publish guard unchanged', function () {
    $site = new WebsiteSite([
        'generated_content' => [
            'generation_mode' => 'template',
            'sections' => [['type' => 'hero']],
        ],
    ]);

    WebsiteSectionPublishGuard::assertCanPublish($site);

    expect(true)->toBeTrue();
});

test('generation duplicate finder skips short shared copy', function () {
    $structured = ['home' => []];
    $completed = [
        'home:hero:1' => [
            'type' => 'hero',
            'generation_status' => 'completed',
            'headline' => 'Acme Labs',
            'body' => 'Welcome',
        ],
    ];

    $dup = WebsiteSectionDuplicateGuard::findDuplicateSlotOnPage(
        $structured,
        $completed,
        'home',
        'home:about:2',
        ['headline' => 'Acme Labs', 'body' => 'Welcome'],
    );

    expect($dup)->toBeNull();
});

test('slot order dedupe preserve sequence helper', function () {
    $slots = ['a:1', 'a:2', 'a:1', 'a:3'];

    expect(WebsiteSectionDuplicateGuard::dedupeSlotOrderPreserveSequence($slots))->toBe(['a:1', 'a:2', 'a:3']);
});