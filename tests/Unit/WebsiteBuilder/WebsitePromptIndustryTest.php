<?php

use Modules\AppWebsiteBuilder\Support\WebsiteAiLayout;
use Modules\AppWebsiteBuilder\Support\WebsiteAiTheme;
use Modules\AppWebsiteBuilder\Support\WebsitePromptIndustry;
use Modules\AppWebsiteBuilder\Support\WebsiteSectionBackground;

test('detects healthcare before spa wellness', function () {
    expect(WebsitePromptIndustry::detect('Family dental clinic downtown', 'dental'))->toBe(WebsitePromptIndustry::HEALTHCARE)
        ->and(WebsitePromptIndustry::detect('Luxury day spa massage', 'beauty'))->toBe(WebsitePromptIndustry::SPA_WELLNESS);
});

test('detects education and not saas lms platform alone', function () {
    expect(WebsitePromptIndustry::detect('LMS software platform for enterprises', 'saas'))->toBe(WebsitePromptIndustry::SAAS)
        ->and(WebsitePromptIndustry::detect('Private high school academy', 'education'))->toBe(WebsitePromptIndustry::EDUCATION);
});

test('detects professional services before generic saas', function () {
    expect(WebsitePromptIndustry::detect('Management consulting firm for CFOs', 'consulting'))->toBe(WebsitePromptIndustry::PROFESSIONAL)
        ->and(WebsitePromptIndustry::detect('B2B SaaS analytics startup', 'software'))->toBe(WebsitePromptIndustry::SAAS);
});

test('architecture studio maps to creative agency not trades', function () {
    expect(WebsitePromptIndustry::detect('Architecture firm residential design', 'studio'))->toBe(WebsitePromptIndustry::AGENCY)
        ->and(WebsitePromptIndustry::detect('HVAC roofing contractor', 'trades'))->toBe(WebsitePromptIndustry::CONSTRUCTION);
});

test('healthcare layout resolve uses list check and muted or default background', function () {
    $layout = WebsiteAiLayout::resolve([], 'clinic', 'Community medical clinic and urgent care', 'hc-seed');

    expect($layout['prompt_industry'])->toBe(WebsitePromptIndustry::HEALTHCARE)
        ->and($layout['highlights'])->toBe('list-check')
        ->and(in_array($layout['services'], ['feature-list', 'icon-row'], true))->toBeTrue()
        ->and(in_array($layout['section_background'], ['default', 'muted'], true))->toBeTrue()
        ->and(in_array($layout['skin'], ['glass', 'corporate'], true))->toBeTrue();
});

test('education layout resolve uses alternate section background', function () {
    $layout = WebsiteAiLayout::resolve([], 'school', 'Elementary school campus open day', 'edu-seed');

    expect($layout['prompt_industry'])->toBe(WebsitePromptIndustry::EDUCATION)
        ->and($layout['services'])->toBe('feature-list')
        ->and($layout['highlights'])->toBe('icon-cards')
        ->and($layout['section_background'])->toBe('alternate');
});

test('professional services layout uses corporate skin and stat or icon highlights', function () {
    $layout = WebsiteAiLayout::resolve([], 'legal', 'Law firm litigation practice', 'pro-seed');

    expect($layout['prompt_industry'])->toBe(WebsitePromptIndustry::PROFESSIONAL)
        ->and($layout['skin'])->toBe('corporate')
        ->and($layout['services'])->toBe('feature-list')
        ->and(in_array($layout['highlights'], ['stat-row', 'icon-cards'], true))->toBeTrue()
        ->and($layout['section_background'])->toBe('alternate');
});

test('explicit user layout choice beats industry and ai defaults', function () {
    $layout = WebsiteAiLayout::resolve(
        ['hero' => 'banner'],
        'clinic',
        'Dental clinic — use hero center layout',
        'user-pick',
    );

    expect($layout['hero'])->toBe('center')
        ->and($layout['highlights'])->toBe('list-check');
});

test('user explicit variant in prompt overrides industry hero', function () {
    $layout = WebsiteAiLayout::resolve([], 'clinic', 'Community clinic with hero overlap style', 'user-hero');

    expect($layout['hero'])->toBe('overlap');
});

test('ai layout beats industry php defaults', function () {
    $layout = WebsiteAiLayout::resolve(
        [
            'nav' => 'light',
            'hero' => 'banner',
            'about' => 'split',
            'services' => 'menu-rows',
            'highlights' => 'stat-row',
            'faq' => 'simple',
            'contact' => 'minimal-bar',
            'sections' => ['about', 'services', 'highlights', 'faq', 'contact'],
            'skin' => 'pulse',
        ],
        'clinic',
        'Medical clinic',
        'ai-wins',
    );

    expect($layout['hero'])->toBe('banner')
        ->and($layout['services'])->toBe('menu-rows')
        ->and($layout['skin'])->toBe('pulse');
});

test('healthcare theme resolve prefers airy rhythm', function () {
    $theme = WebsiteAiTheme::resolve([], 'Pediatric clinic checkups', '#0d9488', '', 'th-seed');

    expect($theme['section_rhythm'])->toBe('airy')
        ->and($theme['surface'])->toBe('light');
});

test('section background industry recommendation respects allowed modes', function () {
    expect(WebsiteSectionBackground::recommendedModeForIndustry(WebsitePromptIndustry::EDUCATION, 'x'))->toBe('alternate')
        ->and(WebsiteSectionBackground::recommendedModeForIndustry(WebsitePromptIndustry::HEALTHCARE, 'seed-a'))->toBeIn(['default', 'muted']);
});

test('restaurant industry behavior preserved', function () {
    $layout = WebsiteAiLayout::resolve([], 'restaurant', 'Italian bistro dinner menu', 'food-seed');

    expect($layout['prompt_industry'])->toBe(WebsitePromptIndustry::RESTAURANT)
        ->and($layout['services'])->toBe('menu-rows')
        ->and($layout['skin'])->toBe('marketplace');
});

test('prompt instructions include industry guidance', function () {
    expect(WebsiteAiLayout::promptInstructions())->toContain('Healthcare / clinic')
        ->and(WebsiteAiTheme::promptInstructions())->toContain('coherent layout+theme');
});