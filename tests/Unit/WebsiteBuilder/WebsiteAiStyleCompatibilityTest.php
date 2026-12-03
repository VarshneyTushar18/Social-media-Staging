<?php

use Illuminate\Support\Facades\Log;
use Modules\AppWebsiteBuilder\Support\WebsiteAiStyleCompatibility;
use Modules\AppWebsiteBuilder\Support\WebsiteFontPairs;

test('compatibility does nothing when AI values already fit', function () {
    Log::spy();

    $payload = WebsiteAiStyleCompatibility::apply([
        'design_version' => 2,
        'layout_variety_seed' => 'seed-ok',
        'layout_config' => ['skin' => 'modern', 'global' => ['skin' => 'modern']],
        'theme' => [
            'surface' => 'light',
            'card_style' => 'elevated',
            'cta_style' => 'rounded',
            'heading_weight' => 'bold',
            'font_pair' => 'inter',
        ],
    ], 'seed-ok');

    expect($payload['theme']['style_fixes'] ?? null)->toBeNull()
        ->and($payload['theme']['font_pair'])->toBe('inter');
    Log::shouldNotHaveReceived('warning');
});

test('luxury skin rejects pill cta and black heading weight', function () {
    Log::spy();

    $payload = WebsiteAiStyleCompatibility::apply([
        'design_version' => 2,
        'layout_variety_seed' => 'luxury-seed-1',
        'layout_config' => ['skin' => 'luxury'],
        'theme' => [
            'surface' => 'dark',
            'cta_style' => 'pill',
            'heading_weight' => 'black',
            'card_style' => 'glass',
            'font_pair' => 'elegant',
        ],
    ], 'luxury-seed-1');

    expect($payload['theme']['cta_style'])->not->toBe('pill')
        ->and($payload['theme']['heading_weight'])->not->toBe('black')
        ->and($payload['theme']['style_fixes'] ?? [])->not->toBe([]);
    Log::shouldHaveReceived('warning');
});

test('dark saas skin upgrades bordered cards', function () {
    $payload = WebsiteAiStyleCompatibility::apply([
        'design_version' => 2,
        'layout_variety_seed' => 'saas-dark',
        'layout_config' => ['skin' => 'saas'],
        'theme' => [
            'surface' => 'dark',
            'card_style' => 'bordered',
            'cta_style' => 'rounded',
            'heading_weight' => 'bold',
            'font_pair' => 'tech',
        ],
    ], 'saas-dark');

    expect($payload['theme']['card_style'])->toBeIn(['elevated', 'glass'])
        ->and($payload['theme']['card_style'])->not->toBe('bordered');
});

test('dark pulse and glass skins upgrade bordered cards', function () {
    foreach (['pulse', 'glass'] as $skin) {
        $payload = WebsiteAiStyleCompatibility::apply([
            'design_version' => 2,
            'layout_variety_seed' => $skin.'-dark',
            'layout_config' => ['skin' => $skin],
            'theme' => [
                'surface' => 'dark',
                'card_style' => 'bordered',
                'cta_style' => 'rounded',
                'heading_weight' => 'bold',
                'font_pair' => 'tech',
            ],
        ], $skin.'-dark');

        expect($payload['theme']['card_style'])->toBeIn(['elevated', 'glass']);
    }
});

test('glass skin rejects flat card style', function () {
    $payload = WebsiteAiStyleCompatibility::apply([
        'design_version' => 2,
        'layout_variety_seed' => 'glass-flat',
        'layout_config' => ['skin' => 'glass'],
        'theme' => [
            'surface' => 'light',
            'card_style' => 'flat',
            'cta_style' => 'rounded',
            'heading_weight' => 'bold',
            'font_pair' => 'tech',
        ],
    ], 'glass-flat');

    expect($payload['theme']['card_style'])->not->toBe('flat');
});

test('marketplace skin rejects square cta', function () {
    $payload = WebsiteAiStyleCompatibility::apply([
        'design_version' => 2,
        'layout_variety_seed' => 'market-square',
        'layout_config' => ['skin' => 'marketplace'],
        'theme' => [
            'surface' => 'warm',
            'card_style' => 'bordered',
            'cta_style' => 'square',
            'heading_weight' => 'bold',
            'font_pair' => 'friendly',
        ],
    ], 'market-square');

    expect($payload['theme']['cta_style'])->not->toBe('square')
        ->and($payload['theme']['cta_style'])->toBeIn(['rounded', 'pill']);
});

test('font pair must fit skin table', function () {
    $payload = WebsiteAiStyleCompatibility::apply([
        'design_version' => 2,
        'layout_variety_seed' => 'luxury-tech-font',
        'layout_config' => ['skin' => 'luxury'],
        'theme' => [
            'surface' => 'dark',
            'card_style' => 'glass',
            'cta_style' => 'square',
            'heading_weight' => 'normal',
            'font_pair' => 'tech',
        ],
    ], 'luxury-tech-font');

    expect($payload['theme']['font_pair'])->toBeIn(WebsiteAiStyleCompatibility::FONT_PAIRS_BY_SKIN['luxury'])
        ->and($payload['theme']['font_pair'])->not->toBe('tech');
});

test('pickAmong rotates choice with seed', function () {
    $a = WebsiteAiStyleCompatibility::pickAmong(['square', 'rounded'], 'seed-a', 'cta');
    $b = WebsiteAiStyleCompatibility::pickAmong(['square', 'rounded'], 'seed-b', 'cta');

    expect($a)->toBeIn(['square', 'rounded'])
        ->and($b)->toBeIn(['square', 'rounded']);
});

test('non v2 payload is untouched', function () {
    $payload = WebsiteAiStyleCompatibility::apply([
        'layout_config' => ['skin' => 'luxury'],
        'theme' => ['cta_style' => 'pill'],
    ]);

    expect($payload['theme']['cta_style'])->toBe('pill')
        ->and($payload['design_version'] ?? null)->toBeNull();
});

test('allowed font for skin is kept', function () {
    $fits = WebsiteAiStyleCompatibility::FONT_PAIRS_BY_SKIN['studio'];

    foreach ($fits as $pair) {
        $payload = WebsiteAiStyleCompatibility::apply([
            'design_version' => 2,
            'layout_variety_seed' => 'keep-'.$pair,
            'layout_config' => ['skin' => 'studio'],
            'theme' => [
                'surface' => 'light',
                'card_style' => 'elevated',
                'cta_style' => 'rounded',
                'heading_weight' => 'bold',
                'font_pair' => $pair,
            ],
        ], 'keep-'.$pair);

        expect($payload['theme']['font_pair'])->toBe($pair);
    }

    expect(WebsiteFontPairs::defaultForSkin('studio'))->toBe('editorial');
});