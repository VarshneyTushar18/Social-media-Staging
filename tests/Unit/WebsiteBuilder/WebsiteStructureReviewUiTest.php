<?php

use Modules\AppWebsiteBuilder\Support\WebsiteStructurePlan;
use Modules\AppWebsiteBuilder\Support\WebsiteStructurePlanMutator;
use Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan;

test('structure review partial allows removing sections only', function () {
    $path = base_path('modules/AppWebsiteBuilder/Resources/views/partials/create-website-structure-review.blade.php');
    $contents = file_get_contents($path);

    expect($contents)->toContain(__('Site name'))
        ->and($contents)->not->toContain(__('Add section'))
        ->and($contents)->not->toContain(__('Add page'))
        ->and($contents)->not->toContain(__('Delete page'))
        ->and($contents)->not->toContain(__('Navbar'))
        ->and($contents)->not->toContain(__('Footer'))
        ->and($contents)->toContain('wire:click="removeStructureSection')
        ->and($contents)->not->toContain('reorderStructureSections')
        ->and($contents)->not->toContain('data-section-id')
        ->and($contents)->not->toContain('wire:click="removeStructurePage')
        ->and($contents)->not->toContain('addStructureSectionOnPage')
        ->and($contents)->not->toContain('addStructurePageBySlug');
});

test('wizard review step does not require separate confirm structure button', function () {
    $path = base_path('modules/AppWebsiteBuilder/Resources/views/livewire/create-website-wizard.blade.php');
    $contents = file_get_contents($path);

    expect($contents)->not->toContain('wire:click="confirmStructure')
        ->and($contents)->toContain('wire:submit="generateFromUserPrompt"')
        ->and($contents)->toContain(__('Ready to generate?'))
        ->and($contents)->toContain('continueFromMethod')
        ->and($contents)->toContain('@entangle(\'pendingBuildPath\').live');
});

test('create website wizard does not define structure reorder handlers', function () {
    $path = base_path('modules/AppWebsiteBuilder/Livewire/CreateWebsiteWizard.php');
    $contents = file_get_contents($path);

    expect($contents)->not->toContain('function moveStructurePage')
        ->and($contents)->not->toContain('function moveStructureSection')
        ->and($contents)->not->toContain('function moveStructureSectionToPage');
});

test('section data remains in plan for generation after detection', function () {
    $base = WebsiteStructurePlan::normalizeFromAiPayload([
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

    $plan = WebsiteStructurePlanMutator::ensureSectionIds($base);
    $confirmed = WebsiteStructurePlan::normalizeUserConfirmedPlan($plan);

    expect($confirmed['pages'][0]['sections'])->toHaveCount(2)
        ->and(collect($confirmed['pages'][0]['sections'])->pluck('type')->all())->toBe(['hero', 'faq']);
});

test('addable section types lists unused types and generic', function () {
    $plan = WebsiteStructurePlanMutator::ensureSectionIds([
        'pages' => [
            [
                'name' => 'Home',
                'slug' => 'home',
                'sections' => [
                    ['id' => 'a', 'name' => 'Hero', 'type' => 'hero', 'order' => 1, 'source' => WebsiteStructurePlan::SOURCE_USER],
                ],
            ],
        ],
    ]);

    $addable = WebsiteStructurePlanMutator::addableSectionTypes($plan, WebsiteWizardPagePlan::PAGE_HOME);
    $values = collect($addable)->pluck('value')->all();

    expect($values)->toContain('hero', 'about', 'generic', 'services');
});

test('user-added pages start empty and manual sections are user requested', function () {
    $plan = WebsiteStructurePlanMutator::ensureSectionIds([
        'pages' => [
            [
                'name' => 'Home',
                'slug' => 'home',
                'sections' => [
                    ['name' => 'Hero', 'type' => 'hero', 'order' => 1, 'source' => WebsiteStructurePlan::SOURCE_AI],
                ],
            ],
        ],
    ]);

    $plan = WebsiteStructurePlanMutator::addPage($plan, WebsiteWizardPagePlan::PAGE_BLOG);
    $blog = collect($plan['pages'])->firstWhere('slug', 'blog');

    expect($blog['sections'])->toBe([])
        ->and($blog['added_by_user'] ?? false)->toBeTrue()
        ->and($plan['customized_by_user'] ?? false)->toBeTrue();

    $plan = WebsiteStructurePlanMutator::addSection($plan, WebsiteWizardPagePlan::PAGE_BLOG, 'listing');
    $blog = collect($plan['pages'])->firstWhere('slug', 'blog');

    expect($blog['sections'][0]['source'])->toBe(WebsiteStructurePlan::SOURCE_USER)
        ->and($blog['sections'][0]['type'])->toBe('listing');
});

test('wizard component defines section remove handler', function () {
    $path = base_path('modules/AppWebsiteBuilder/Livewire/CreateWebsiteWizard.php');
    $contents = file_get_contents($path);

    expect($contents)->toContain('function removeStructureSection');
});