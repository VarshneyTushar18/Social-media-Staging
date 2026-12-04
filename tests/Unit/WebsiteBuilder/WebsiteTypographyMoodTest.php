<?php

use Modules\AppWebsiteBuilder\Support\WebsiteAiStyleCompatibility;
use Modules\AppWebsiteBuilder\Support\WebsiteCompositionRender;
use Modules\AppWebsiteBuilder\Support\WebsiteDesignDiversity;
use Modules\AppWebsiteBuilder\Support\WebsiteTypographyMood;

test('typography mood css variables apply only for diversity sites with valid mood', function () {
    config(['website_builder.design_diversity' => true]);

    $content = [
        'design_version' => 2,
        'design_diversity' => true,
        'design_intent' => ['typography_mood' => 'editorial-serif'],
        'generation_mode' => 'prompt',
    ];

    $vars = WebsiteCompositionRender::typographyCssVariables($content, true);

    expect($vars)->toHaveKey('--lp-type-h1-leading')
        ->and($vars['--lp-type-body-max'])->toBe('60ch')
        ->and(WebsiteCompositionRender::typographyCssVariables(['design_version' => 2], true))->toBe([]);
});

test('typography mood harmonizes font pair with skin allow list', function () {
    $picked = WebsiteTypographyMood::harmonizeFontPair(
        'editorial-serif',
        'inter',
        WebsiteAiStyleCompatibility::FONT_PAIRS_BY_SKIN['luxury'],
        'seed-typography',
    );

    expect($picked)->toBeIn(['editorial', 'elegant']);
});

test('diversity modifier class includes typography mood', function () {
    config(['website_builder.design_diversity' => true]);

    $classes = WebsiteCompositionRender::modifierBodyClasses([
        'design_version' => 2,
        'design_diversity' => true,
        'design_intent' => [
            'composition_profile' => 'editorial',
            'typography_mood' => 'tech-mono',
        ],
    ], true);

    expect($classes)->toContain('lp-typography-mood-tech-mono')
        ->and($classes)->toContain('lp-composition-profile-editorial');
});

test('style compatibility nudges font pair when diversity mood conflicts', function () {
    $payload = [
        'design_version' => 2,
        'design_diversity' => true,
        'design_intent' => ['typography_mood' => 'elegant-display'],
        'layout_config' => ['skin' => 'luxury'],
        'theme' => ['font_pair' => 'tech', 'surface' => 'light'],
        'layout_variety_seed' => 'mood-harmony',
    ];

    $fixed = WebsiteAiStyleCompatibility::apply($payload, 'mood-harmony');

    expect($fixed['theme']['font_pair'])->toBeIn(['elegant', 'editorial']);
});

test('typography mood stylesheet and safelist cover all moods', function () {
    $styles = file_get_contents(base_path(
        'modules/AppWebsiteBuilder/Resources/views/partials/landing/v2-typography-mood-styles.blade.php',
    ));
    $safelist = file_get_contents(base_path('modules/AppWebsiteBuilder/export-build/landing-export.safelist.css'));

    expect($styles)->toContain('--lp-type-h1-size')
        ->and($styles)->toContain('lp-typography-mood-tech-mono')
        ->and($safelist)->toContain('lp-typography-mood-neutral-sans')
        ->and($safelist)->toContain('lp-typography-mood-tech-mono');
});

test('design diversity prompt documents typography moods and font pairing', function () {
    $addendum = \Modules\AppWebsiteBuilder\Support\WebsiteDesignDiversityPrompt::shellAddendum();

    expect($addendum)->toContain('typography_mood tech-mono')
        ->and($addendum)->toContain('theme.font_pair');
});