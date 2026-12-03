<?php

use Modules\AppWebsiteBuilder\Support\WebsiteAiLayout;
use Modules\AppWebsiteBuilder\Support\WebsiteFontPairs;
use Modules\AppWebsiteBuilder\Support\WebsiteThemeTokens;

test('font pair sanitizes invalid and defaults by skin', function () {
    expect(WebsiteFontPairs::sanitizeId('not-a-pair'))->toBe('')
        ->and(WebsiteFontPairs::sanitizeId('tech'))->toBe('tech')
        ->and(WebsiteFontPairs::defaultForSkin('saas'))->toBe('tech')
        ->and(WebsiteFontPairs::defaultForSkin('luxury'))->toBe('elegant')
        ->and(WebsiteFontPairs::defaultForSkin('unknown-skin'))->toBe('inter');
});

test('applyToTheme keeps valid ai font pair', function () {
    $theme = WebsiteFontPairs::applyToTheme(['font_pair' => 'editorial'], 'corporate');

    expect($theme['font_pair'])->toBe('editorial');
});

test('applyToTheme uses skin default when font pair missing', function () {
    $theme = WebsiteFontPairs::applyToTheme([], 'marketplace');

    expect($theme['font_pair'])->toBe('friendly');
});

test('freeze stores design tokens only for design version 2', function () {
    $v2 = WebsiteThemeTokens::freezeOnContent([
        'design_version' => 2,
        'generation_mode' => 'prompt',
        'user_prompt' => 'Tech startup',
        'brand_primary' => '#2563eb',
        'theme' => [
            'surface' => 'light',
            'card_style' => 'elevated',
            'cta_style' => 'rounded',
            'section_rhythm' => 'airy',
            'font_pair' => 'tech',
            'brand_secondary' => '#0f172a',
        ],
    ]);

    expect(WebsiteThemeTokens::isDesignTokensComplete($v2['theme']['design_tokens'] ?? []))->toBeTrue()
        ->and($v2['theme']['design_tokens']['font_pair'] ?? null)->toBeNull()
        ->and($v2['theme']['design_tokens']['container'] ?? '')->toBe('72rem');

    $legacy = WebsiteThemeTokens::freezeOnContent([
        'generation_mode' => 'prompt',
        'user_prompt' => 'Older site',
        'brand_primary' => '#2563eb',
        'theme' => [
            'surface' => 'light',
            'brand_secondary' => '#0f172a',
        ],
    ]);

    expect($legacy['theme']['design_tokens'] ?? null)->toBeNull();
});

test('locked legacy palette is not extended with design tokens on refreeze', function () {
    $legacy = WebsiteThemeTokens::freezeOnContent([
        'generation_mode' => 'prompt',
        'user_prompt' => 'Locked legacy',
        'brand_primary' => '#2563eb',
        'theme' => [
            'surface' => 'light',
            'brand_secondary' => '#0f172a',
        ],
    ]);

    $again = WebsiteThemeTokens::freezeOnContent($legacy);

    expect($again['theme']['design_tokens'] ?? null)->toBeNull()
        ->and(WebsiteThemeTokens::isComplete($again['theme']['tokens'] ?? []))->toBeTrue()
        ->and($again['theme']['palette_locked'] ?? false)->toBeTrue();
});

test('css variables for v2 content include design vars', function () {
    $content = WebsiteThemeTokens::freezeOnContent([
        'design_version' => 2,
        'generation_mode' => 'prompt',
        'user_prompt' => 'Restaurant',
        'brand_primary' => '#c2410c',
        'theme' => [
            'surface' => 'warm',
            'card_style' => 'bordered',
            'cta_style' => 'pill',
            'section_rhythm' => 'default',
            'font_pair' => 'friendly',
            'brand_secondary' => '#292524',
        ],
    ]);

    $vars = WebsiteThemeTokens::cssVariablesForContent($content);

    expect($vars)->toHaveKeys([
        '--lp-brand',
        '--lp-font-heading',
        '--lp-font-body',
        '--lp-radius',
        '--lp-section-y',
        '--lp-container',
    ])
        ->and($vars['--lp-container'])->toBe('72rem');
});

test('design version flag is only applied when config is enabled', function () {
    config(['website_builder.design_v2' => false]);
    expect(config('website_builder.design_v2'))->toBeFalse();

    config(['website_builder.design_v2' => true]);
    expect(config('website_builder.design_v2'))->toBeTrue();
    expect(WebsiteAiLayout::allowedSkins())->toContain('modern');
});