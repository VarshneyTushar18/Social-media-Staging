<?php

use Modules\AdminSettings\Support\OptionStore;
use Modules\AdminUser\Models\User;
use Modules\AppWebsiteBuilder\Support\WebsitePromptImageBudget;
use Modules\AppWebsiteBuilder\Support\WebsitePromptImageGenerationException;
use Modules\AppWebsiteBuilder\Support\WebsitePromptImagePipeline;
use Modules\AppWebsiteBuilder\Support\WebsitePromptImageSlots;
use Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan;

beforeEach(function (): void {
    $store = Mockery::mock(OptionStore::class);
    $store->shouldReceive('get')
        ->with(WebsitePromptImageBudget::OPTION_KEY, (string) WebsitePromptImageBudget::DEFAULT_LIMIT)
        ->andReturn((string) WebsitePromptImageBudget::DEFAULT_LIMIT);
    $store->shouldReceive('get')
        ->with('ai_image_status', '1')
        ->andReturn('1')
        ->byDefault();
    app()->instance(OptionStore::class, $store);
});

afterEach(function (): void {
    Mockery::close();
});

/**
 * @return array<string, mixed>
 */
function structureBudgetTestContent(array $overrides = []): array
{
    $base = [
        'user_prompt' => 'Professional services business with warm photography.',
        'structure_driven' => true,
        'ai_image_budget_policy' => 'structure_dynamic',
        'structure_plan' => budgetStructurePlanFromStructuredSections(),
        'requested_pages' => [
            WebsiteWizardPagePlan::PAGE_HOME,
            WebsiteWizardPagePlan::PAGE_ABOUT,
            WebsiteWizardPagePlan::PAGE_CONTACT,
            WebsiteWizardPagePlan::PAGE_SERVICES,
        ],
        'structured_sections' => [
            WebsiteWizardPagePlan::PAGE_HOME => [
                ['type' => 'hero', 'structure_slot' => 'home-hero', 'order' => 1, 'image_query' => 'hero scene'],
                ['type' => 'about', 'structure_slot' => 'home-about', 'order' => 2, 'image_query' => 'about scene'],
                ['type' => 'services', 'structure_slot' => 'home-services', 'order' => 3, 'image_query' => 'services'],
                ['type' => 'highlights', 'structure_slot' => 'home-highlights', 'order' => 4, 'image_query' => 'highlights'],
            ],
            WebsiteWizardPagePlan::PAGE_ABOUT => [
                ['type' => 'about', 'structure_slot' => 'about-main', 'order' => 1, 'image_query' => 'about page'],
                ['type' => 'mission_vision', 'structure_slot' => 'about-mv', 'order' => 2, 'image_query' => 'mission'],
            ],
            WebsiteWizardPagePlan::PAGE_CONTACT => [
                ['type' => 'form', 'structure_slot' => 'contact-form', 'order' => 1, 'image_query' => 'form visual'],
                ['type' => 'contact', 'structure_slot' => 'contact-main', 'order' => 2, 'image_query' => 'contact desk'],
            ],
            WebsiteWizardPagePlan::PAGE_SERVICES => [
                ['type' => 'services', 'structure_slot' => 'services-main', 'order' => 1, 'image_query' => 'services list'],
                ['type' => 'highlights', 'structure_slot' => 'services-highlights', 'order' => 2, 'image_query' => 'extra'],
            ],
        ],
    ];

    return array_replace_recursive($base, $overrides);
}

/**
 * @return array{pages: list<array<string, mixed>>}
 */
function budgetTestUser(): User
{
    $user = new User;
    $user->forceFill(['id' => 7, 'name' => 'Budget Tester', 'email' => 'budget@test.example']);

    return $user;
}

/**
 * @return array{pages: list<array<string, mixed>>}
 */
function budgetStructurePlanFromStructuredSections(): array
{
    return [
        'pages' => [
            [
                'slug' => WebsiteWizardPagePlan::PAGE_HOME,
                'sections' => [
                    ['type' => 'hero', 'structure_slot' => 'home-hero', 'order' => 1],
                    ['type' => 'about', 'structure_slot' => 'home-about', 'order' => 2],
                    ['type' => 'services', 'structure_slot' => 'home-services', 'order' => 3],
                    ['type' => 'highlights', 'structure_slot' => 'home-highlights', 'order' => 4],
                ],
            ],
            [
                'slug' => WebsiteWizardPagePlan::PAGE_ABOUT,
                'sections' => [
                    ['type' => 'about', 'structure_slot' => 'about-main', 'order' => 1],
                    ['type' => 'mission_vision', 'structure_slot' => 'about-mv', 'order' => 2],
                ],
            ],
            [
                'slug' => WebsiteWizardPagePlan::PAGE_CONTACT,
                'sections' => [
                    ['type' => 'form', 'structure_slot' => 'contact-form', 'order' => 1],
                    ['type' => 'contact', 'structure_slot' => 'contact-main', 'order' => 2],
                ],
            ],
            [
                'slug' => WebsiteWizardPagePlan::PAGE_SERVICES,
                'sections' => [
                    ['type' => 'services', 'structure_slot' => 'services-main', 'order' => 1],
                    ['type' => 'highlights', 'structure_slot' => 'services-highlights', 'order' => 2],
                ],
            ],
        ],
    ];
}

test('admin default image budget is six when option is absent', function (): void {
    expect(WebsitePromptImageBudget::adminConfiguredLimit())->toBe(6);
});

test('administrator can configure image budget via option store', function (): void {
    $store = Mockery::mock(OptionStore::class);
    $store->shouldReceive('get')
        ->with(WebsitePromptImageBudget::OPTION_KEY, (string) WebsitePromptImageBudget::DEFAULT_LIMIT)
        ->andReturn('8');
    app()->instance(OptionStore::class, $store);

    expect(WebsitePromptImageBudget::adminConfiguredLimit())->toBe(8);
});

test('ai-generated logo counts toward structure budget selection', function (): void {
    $content = structureBudgetTestContent();

    $content = WebsitePromptImageBudget::prepareGenerationPlan($content);
    $selected = $content['ai_image_budget']['selected_slot_ids'] ?? [];

    expect($selected)->toContain('logo');
});

test('uploaded logo is not a budget slot', function (): void {
    $content = structureBudgetTestContent([
        'site_logo_url' => 'https://cdn.example.test/uploads/logo.png',
    ]);

    $content = WebsitePromptImageBudget::prepareGenerationPlan($content);
    $selected = $content['ai_image_budget']['selected_slot_ids'] ?? [];

    expect($selected)->not->toContain('logo');
});

test('six image budget never selects more than six slots', function (): void {
    $content = structureBudgetTestContent();

    $content = WebsitePromptImageBudget::prepareGenerationPlan($content);
    $budget = $content['ai_image_budget'];

    expect(count($budget['selected_slot_ids'] ?? []))->toBeLessThanOrEqual(6);
    expect($budget['configured_limit'])->toBe(6);
    expect(count($budget['excluded_slot_ids'] ?? []))->toBeGreaterThan(0);
    expect($budget['excluded_slot_ids'][0]['reason'] ?? '')->toBe(WebsitePromptImageBudget::REASON_BUDGET_EXHAUSTED);
});

test('eight image budget permits up to eight selections', function (): void {
    $store = Mockery::mock(OptionStore::class);
    $store->shouldReceive('get')
        ->with(WebsitePromptImageBudget::OPTION_KEY, (string) WebsitePromptImageBudget::DEFAULT_LIMIT)
        ->andReturn('8');
    app()->instance(OptionStore::class, $store);

    $content = structureBudgetTestContent();
    $content = WebsitePromptImageBudget::prepareGenerationPlan($content);

    expect(count($content['ai_image_budget']['selected_slot_ids'] ?? []))->toBe(8);
    expect($content['ai_image_budget']['configured_limit'])->toBe(8);
});

test('priority selection is deterministic for identical content', function (): void {
    $a = structureBudgetTestContent();
    $b = structureBudgetTestContent();

    $a = WebsitePromptImageBudget::prepareGenerationPlan($a);
    $b = WebsitePromptImageBudget::prepareGenerationPlan($b);

    expect($a['ai_image_budget']['selected_slot_ids'])->toBe($b['ai_image_budget']['selected_slot_ids']);
});

test('retry preserves stored configured limit and selection', function (): void {
    $content = structureBudgetTestContent();
    $content = WebsitePromptImageBudget::prepareGenerationPlan($content);

    $frozen = $content['ai_image_budget'];
    $content['hero_image_url'] = 'https://cdn.example.test/hero-done.png';
    $content = WebsitePromptImageBudget::prepareGenerationPlan($content);

    expect($content['ai_image_budget']['configured_limit'])->toBe($frozen['configured_limit']);
    expect($content['ai_image_budget']['selected_slot_ids'])->toBe($frozen['selected_slot_ids']);
    expect($content['ai_image_budget']['generated_count'])->toBeGreaterThan($frozen['generated_count']);
});

test('legacy flat prompt sites stay on four slot mode', function (): void {
    $content = [
        'user_prompt' => 'Legacy single-page style prompt site.',
        'sections' => [
            ['type' => 'about'],
            ['type' => 'contact'],
        ],
    ];

    expect(WebsitePromptImageBudget::usesLegacyFourSlotMode($content))->toBeTrue();

    $content = WebsitePromptImageBudget::prepareGenerationPlan($content);

    expect($content['ai_image_budget']['legacy_four_slot'] ?? false)->toBeTrue();
    expect($content['ai_image_budget']['configured_limit'])->toBe(4);
    expect(WebsitePromptImageBudget::selectedSlotIds($content))->toHaveCount(4);
});

test('structure dynamic policy does not use legacy four slot cap', function (): void {
    $content = structureBudgetTestContent();

    expect(WebsitePromptImageBudget::usesLegacyFourSlotMode($content))->toBeFalse();
});

test('preflight credit count respects administrator budget not slot inventory', function (): void {
    $wizard = [
        'user_prompt' => 'Services business with photography.',
        'site_logo_url' => '',
        'logo_prompt' => '',
    ];
    $plan = structureBudgetTestContent()['structure_plan'];

    $count = WebsitePromptImageBudget::preflightCreditCount($wizard, $plan);

    expect($count)->toBeLessThanOrEqual(6);
    expect($count)->toBeGreaterThan(0);
});

test('preflight legacy prompt path reserves four slots without uploaded logo', function (): void {
    expect(WebsitePromptImageBudget::preflightCreditCount(['user_prompt' => 'Legacy prompt website.'], null))->toBe(4);
    expect(WebsitePromptImageBudget::preflightCreditCount([
        'user_prompt' => 'Legacy prompt website.',
        'site_logo_url' => 'https://cdn.example.test/logo-upload.png',
    ], null))->toBe(3);
});

test('structure preflight never includes uploaded logo in selected slots', function (): void {
    $content = structureBudgetTestContent([
        'site_logo_url' => 'https://cdn.example.test/logo-upload.png',
    ]);
    $content = WebsitePromptImageBudget::prepareGenerationPlan($content);

    expect(WebsitePromptImageBudget::selectedSlotIds($content))->not->toContain('logo');
});

test('insufficient credits stop before exhausting administrator budget slots', function (): void {
    $credits = Mockery::mock(\Modules\AppCredits\Support\CreditService::class);
    $credits->shouldReceive('ensureCanConsume')
        ->once()
        ->andThrow(new RuntimeException('Not enough credits to perform this action.'));
    app()->instance(\Modules\AppCredits\Support\CreditService::class, $credits);

    $studio = Mockery::mock(\Modules\AppAIStudio\Support\AiContentStudioService::class);
    $studio->shouldReceive('generateOwnedImagesParallel')->andReturn(['', '', '']);
    app()->instance(\Modules\AppAIStudio\Support\AiContentStudioService::class, $studio);

    $content = [
        'user_prompt' => 'Technology business website.',
        'use_ai_images' => true,
        'site_logo_declined' => true,
        'hero_image_query' => 'modern workspace',
        'sections' => [
            ['type' => 'about', 'image_query' => 'team'],
            ['type' => 'contact', 'image_query' => 'reception'],
        ],
    ];

    try {
        WebsitePromptImagePipeline::generateForContent(budgetTestUser(), $content, 42);
        expect(false)->toBeTrue('Expected exception');
    } catch (WebsitePromptImageGenerationException $exception) {
        expect($exception->content['ai_images_credit_stopped'] ?? false)->toBeTrue();
        expect(count($exception->slotErrors))->toBeGreaterThanOrEqual(1);
        expect($exception->content['ai_image_budget']['generated_count'] ?? 0)->toBeLessThanOrEqual(
            WebsitePromptImageBudget::LEGACY_LIMIT,
        );
    }
});

test('slots needing generation skip satisfied images for credit accounting', function (): void {
    $content = structureBudgetTestContent([
        'site_logo_url' => 'https://cdn.example.test/uploads/logo.png',
        'hero_image_url' => 'https://cdn.example.test/hero.png',
    ]);

    $content = WebsitePromptImageBudget::prepareGenerationPlan($content);

    foreach (WebsitePromptImageBudget::selectedSlotIds($content) as $slotId) {
        if ($slotId === 'hero_background') {
            expect(WebsitePromptImageSlots::slotNeedsGeneration($content, $slotId))->toBeFalse();
        }
    }

    expect(WebsitePromptImageBudget::selectedSlotsNeedingGeneration($content))->not->toContain('hero_background');
});