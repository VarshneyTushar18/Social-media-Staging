<?php

use Illuminate\Support\Facades\View;
use Modules\AppWebsiteBuilder\Support\WebsiteContentLanguage;
use Modules\AppWebsiteBuilder\Support\WebsiteDesignPhase3;
use Modules\AppWebsiteBuilder\Support\WebsiteDesignPhase4;
use Modules\AppWebsiteBuilder\Support\WebsiteDesignV4Prompt;
use Modules\AppWebsiteBuilder\Support\WebsiteLandingPageHead;
use Modules\AppWebsiteBuilder\Support\WebsiteSectionContentSchemas;

test('phase 4 marker is boolean design_phase4 only', function () {
    config(['website_builder.design_v2' => true, 'website_builder.design_v2_phase4' => true]);

    $marked = WebsiteDesignPhase4::applyGenerationMarker(['design_version' => 2]);
    $marked = WebsiteDesignPhase3::applyGenerationMarker($marked);

    expect($marked['design_phase4'] ?? null)->toBeTrue()
        ->and($marked['design_phase'] ?? null)->toBe(3);
});

test('phase 4 marker off does not strip existing marker on content', function () {
    config(['website_builder.design_v2_phase4' => false]);

    $content = ['design_version' => 2, 'design_phase4' => true];
    $reapply = WebsiteDesignPhase4::applyGenerationMarker($content);

    expect($reapply['design_phase4'] ?? null)->toBeTrue();
});

test('content language validates allow list and falls back to app locale', function () {
    app()->setLocale('fr_FR');

    expect(WebsiteContentLanguage::sanitize('es'))->toBe('es')
        ->and(WebsiteContentLanguage::sanitize('xx'))->toBe('')
        ->and(WebsiteContentLanguage::resolve('bad'))->toBe('fr')
        ->and(WebsiteContentLanguage::htmlDirection('ar'))->toBe('rtl')
        ->and(WebsiteContentLanguage::htmlDirection('ur'))->toBe('rtl');
});

test('team schema for phase 4 forbids personal names in prompt text', function () {
    $schema = WebsiteSectionContentSchemas::jsonSchemaInstructions('team', true);

    expect($schema)->toContain('never a personal name')
        ->and($schema)->toContain('Lead Cleaner');

    $legacy = WebsiteSectionContentSchemas::jsonSchemaInstructions('team', false);
    expect($legacy)->not->toContain('never a personal name');
});

test('section prompt includes language rule only for phase 4', function () {
    config(['website_builder.design_v2_phase5' => false]);

    $with = WebsiteSectionContentSchemas::userPromptForSection(
        'Acme',
        'Brief',
        'home',
        'Home',
        'about',
        [],
        '{}',
        true,
    );
    $without = WebsiteSectionContentSchemas::userPromptForSection(
        'Acme',
        'Brief',
        'home',
        'Home',
        'about',
        [],
        '{}',
        false,
    );

    expect($with)->toContain(WebsiteContentLanguage::languagePromptRule())
        ->and($without)->not->toContain('Write all visible text in the same language');
});

test('page head meta renders description and skips title when requested', function () {
    $html = View::make('appwebsitebuilder::partials.landing.page-head-meta', [
        'skipTitle' => true,
        'pageHeadMeta' => [
            'title' => 'Acme Co',
            'description' => 'We clean offices fast.',
            'og_image' => 'https://cdn.example/hero.jpg',
            'favicon' => 'https://cdn.example/logo.png',
            'hero_preload' => 'https://cdn.example/hero.jpg',
        ],
    ])->render();

    expect($html)->not->toContain('<title>')
        ->and($html)->toContain('name="description"')
        ->and($html)->toContain('og:description')
        ->and($html)->toContain('rel="preload"')
        ->and($html)->not->toContain('canonical');
});

test('meta description trims to about 155 characters', function () {
    $long = str_repeat('Word ', 40);
    $trimmed = WebsiteLandingPageHead::trimMetaDescription($long);

    expect(mb_strlen($trimmed))->toBeLessThanOrEqual(155);
});

test('shell addendum mentions content_language', function () {
    expect(WebsiteDesignV4Prompt::shellAddendum())->toContain('content_language');
});