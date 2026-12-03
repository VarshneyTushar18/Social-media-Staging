<?php

use Modules\AppWebsiteBuilder\Support\WebsiteAiLayout;
use Modules\AppWebsiteBuilder\Support\WebsiteBrandPalette;
use Modules\AppWebsiteBuilder\Support\WebsiteDesignPhase3;
use Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan;

test('phase 3 marker is stored only when v2 and config enabled', function () {
    config(['website_builder.design_v2' => true, 'website_builder.design_v2_phase3' => true]);

    $marked = WebsiteDesignPhase3::applyGenerationMarker(['design_version' => 2]);

    expect($marked['design_phase'] ?? null)->toBe(3);
});

test('phase 3 marker is not stored when config disabled', function () {
    config(['website_builder.design_v2' => true, 'website_builder.design_v2_phase3' => false]);

    $marked = WebsiteDesignPhase3::applyGenerationMarker(['design_version' => 2]);

    expect($marked['design_phase'] ?? null)->toBeNull();
});

test('resolve stores phase 3 layout values only when generation flag on', function () {
    config(['website_builder.design_v2_phase3' => true]);

    $withPhase3 = WebsiteAiLayout::resolve(
        ['pages' => [WebsiteWizardPagePlan::PAGE_ABOUT => ['team' => 'large-cards']]],
        'cafe',
        'Local pizza restaurant with delivery',
        'phase3-seed',
        true,
    );

    expect($withPhase3['services'] ?? null)->not->toBe('')
        ->and(in_array($withPhase3['highlights'] ?? '', WebsiteAiLayout::allowedVariants(true)['highlights'], true))->toBeTrue()
        ->and($withPhase3['pages'][WebsiteWizardPagePlan::PAGE_ABOUT]['team'] ?? null)->toBe('large-cards');

    $withoutPhase3 = WebsiteAiLayout::resolve([], 'cafe', 'Local pizza restaurant', 'legacy-seed', false);

    expect(in_array((string) ($withoutPhase3['services'] ?? ''), ['numbered-steps', 'bento'], true))->toBeFalse()
        ->and((string) ($withoutPhase3['highlights'] ?? ''))->not->toBe('big-numbers');
});

test('invalid phase 3 layout value falls back on resolve for page without marker', function () {
    $stored = [
        'global' => [
            'nav' => 'light',
            'hero' => 'split',
            'about' => 'split',
            'services' => 'bento',
            'highlights' => 'big-numbers',
            'faq' => 'accordion',
            'contact' => 'gradient',
        ],
        'skin' => 'modern',
    ];

    $page = WebsiteAiLayout::resolveForPage($stored, WebsiteWizardPagePlan::PAGE_HOME, true, false);

    expect($page['services'])->toBe('image-cards')
        ->and($page['highlights'])->toBe('stat-row');
});

test('valid phase 3 layout kept when content has design phase marker', function () {
    $stored = [
        'global' => [
            'nav' => 'light',
            'hero' => 'split',
            'about' => 'split',
            'services' => 'numbered-steps',
            'highlights' => 'big-numbers',
            'faq' => 'accordion',
            'contact' => 'gradient',
        ],
        'skin' => 'modern',
    ];

    $page = WebsiteAiLayout::resolveForPage($stored, WebsiteWizardPagePlan::PAGE_HOME, true, true);

    expect($page['services'])->toBe('numbered-steps')
        ->and($page['highlights'])->toBe('big-numbers');
});

test('wizard logo hex uses category primary for phase 3 config', function () {
    config(['website_builder.design_v2' => true, 'website_builder.design_v2_phase3' => true]);

    $hex = WebsiteBrandPalette::wizardLogoBrandHex('Metro Pizza Kitchen', 'slice emblem logo');

    expect($hex)->not->toBe(WebsiteBrandPalette::DEFAULT_PRIMARY)
        ->and($hex)->toMatch('/^#[0-9a-f]{6}$/i');
});

test('wizard logo hex stays default for general category or legacy config', function () {
    config(['website_builder.design_v2' => true, 'website_builder.design_v2_phase3' => true]);

    expect(WebsiteBrandPalette::wizardLogoBrandHex('Acme Co', 'abstract mark'))
        ->toBe(WebsiteBrandPalette::DEFAULT_PRIMARY);

    config(['website_builder.design_v2_phase3' => false]);

    expect(WebsiteBrandPalette::wizardLogoBrandHex('Metro Pizza Kitchen', 'pizza emblem'))
        ->toBe(WebsiteBrandPalette::DEFAULT_PRIMARY);
});