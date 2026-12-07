<?php

use Modules\AppWebsiteBuilder\Support\WebsiteAiLayout;
use Modules\AppWebsiteBuilder\Support\WebsiteDesignDiversity;
use Modules\AppWebsiteBuilder\Support\WebsiteDesignDiversityPrompt;
use Modules\AppWebsiteBuilder\Support\WebsiteDesignIntent;

beforeEach(function () {
    config([
        'website_builder.design_v2' => true,
        'website_builder.design_diversity' => false,
    ]);
});

test('diversity config defaults to false in module config file', function () {
    $config = file_get_contents(base_path('modules/AppWebsiteBuilder/config/website_builder.php'));

    expect($config)->toContain("env('WEBSITE_BUILDER_DESIGN_DIVERSITY', false)");
});

test('diversity marker applies only on v2 when flag enabled', function () {
    config(['website_builder.design_diversity' => true]);

    $marked = WebsiteDesignDiversity::applyGenerationMarker(['design_version' => 2]);

    expect($marked['design_diversity'] ?? null)->toBeTrue()
        ->and(WebsiteDesignDiversity::contentHasDiversity($marked))->toBeTrue();
});

test('diversity marker does not apply when flag disabled', function () {
    config(['website_builder.design_diversity' => false]);

    $marked = WebsiteDesignDiversity::applyGenerationMarker(['design_version' => 2]);

    expect($marked)->not->toHaveKey('design_diversity')
        ->and(WebsiteDesignDiversity::willApplyOnNewGeneration())->toBeFalse();
});

test('diversity marker off does not remove existing marker on stored content', function () {
    config(['website_builder.design_diversity' => false]);

    $content = ['design_version' => 2, 'design_diversity' => true];
    $reapply = WebsiteDesignDiversity::applyGenerationMarker($content);

    expect($reapply['design_diversity'] ?? null)->toBeTrue()
        ->and(WebsiteDesignDiversity::contentHasDiversity($reapply))->toBeTrue();
});

test('legacy v2 content without marker is not treated as diversity site', function () {
    expect(WebsiteDesignDiversity::contentHasDiversity(['design_version' => 2, 'design_phase5' => true]))->toBeFalse();
});

test('design intent normalizes allow-listed fields and drops invalid values', function () {
    $intent = WebsiteDesignIntent::normalizeDesignIntent([
        'visual_direction' => 'Dark neon esports vibe.',
        'composition_profile' => 'immersive',
        'typography_mood' => 'not-a-real-mood',
        'color_story' => 'Primary accents on deep slate.',
        'differentiation_notes' => 'Bold diagonal energy.',
    ]);

    expect($intent['composition_profile'])->toBe('immersive')
        ->and($intent)->not->toHaveKey('typography_mood')
        ->and($intent['visual_direction'])->toBe('Dark neon esports vibe.');
});

test('invalid composition values are stripped during normalization', function () {
    $compositions = WebsiteDesignIntent::normalizeCompositions([
        'hero' => 'overlap',
        'services' => 'totally-invalid',
        'section_backgrounds' => ['about' => 'muted', 'faq' => 'nope'],
    ]);

    expect($compositions['hero'])->toBe('overlap')
        ->and($compositions)->not->toHaveKey('services')
        ->and($compositions['section_backgrounds']['about'] ?? null)->toBe('muted')
        ->and($compositions['section_backgrounds']['faq'] ?? null)->toBeNull();
});

test('compositions fill missing layout keys but do not override valid layout', function () {
    $merged = WebsiteDesignIntent::mergeCompositionsIntoLayoutInput(
        ['hero' => 'center', 'nav' => 'dark'],
        ['hero' => 'overlap', 'services' => 'bento', 'highlights' => 'invalid'],
    );

    expect($merged['hero'])->toBe('center')
        ->and($merged['services'])->toBe('bento')
        ->and($merged)->not->toHaveKey('highlights');
});

test('normalize from shell stores fingerprint and attaches to payload shape', function () {
    $shell = [
        'design_intent' => [
            'visual_direction' => 'Playful mobile game.',
            'composition_profile' => 'playful',
        ],
        'compositions' => ['hero' => 'banner'],
        'layout' => [],
    ];

    $normalized = WebsiteDesignIntent::normalizeFromShell($shell, []);
    $payload = WebsiteDesignIntent::attachToPayload(['design_version' => 2], $normalized);

    expect($payload['design_fingerprint'])->toBeString()->not->toBe('')
        ->and($payload['design_intent']['composition_profile'])->toBe('playful')
        ->and($payload['compositions']['hero'])->toBe('banner')
        ->and($normalized['layout_input']['hero'])->toBe('banner');
});

test('complete ai layout with diversity keeps ai hero and layout source ai', function () {
    $complete = [
        'nav' => 'dark',
        'hero' => 'overlap',
        'about' => 'split-reverse',
        'services' => 'bento',
        'highlights' => 'big-numbers',
        'faq' => 'simple',
        'contact' => 'minimal-bar',
        'sections' => ['about', 'services', 'highlights', 'faq', 'contact'],
        'skin' => 'pulse',
    ];

    $layout = WebsiteAiLayout::resolve(
        $complete,
        'clinic',
        'Community medical clinic with overlap hero',
        'div-complete-seed',
        true,
        true,
    );

    expect($layout['hero'])->toBe('overlap')
        ->and($layout['layout_source'])->toBe('ai')
        ->and($layout['services'])->toBe('bento');
});

test('incomplete layout with diversity skips industry hints and uses hash fallback', function () {
    $incomplete = [
        'nav' => 'light',
        'sections' => ['about', 'services', 'highlights', 'faq', 'contact'],
        'skin' => 'modern',
    ];

    $withDiversity = WebsiteAiLayout::resolve(
        $incomplete,
        'clinic',
        'Community medical clinic',
        'div-incomplete-a',
        false,
        true,
    );

    $withLegacy = WebsiteAiLayout::resolve(
        $incomplete,
        'clinic',
        'Community medical clinic',
        'div-incomplete-a',
        false,
        false,
    );

    expect($withDiversity['layout_source'])->toBe('inferred')
        ->and($withLegacy['layout_source'])->toBe('prompt_inferred');
});

test('diversity prompt addendum mentions design_intent and compositions', function () {
    $addendum = WebsiteDesignDiversityPrompt::shellAddendum();

    expect($addendum)->toContain('design_intent')
        ->and($addendum)->toContain('compositions')
        ->and($addendum)->toContain('composition_profile');
});