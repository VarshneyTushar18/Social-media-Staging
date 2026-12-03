<?php

use Modules\AppWebsiteBuilder\Support\WebsiteBrandPalette;
use Modules\AppWebsiteBuilder\Support\WebsiteLandingAssets;
use Modules\AppWebsiteBuilder\Support\WebsiteThemeTokens;

test('freeze stores complete tokens and palette lock for prompt content', function () {
    $content = [
        'generation_mode' => 'prompt',
        'user_prompt' => 'A boutique spa in Miami',
        'brand_primary' => '#0d9488',
        'layout_variety_seed' => 'abc123seed',
        'theme' => [
            'source' => 'ai',
            'surface' => 'cool',
            'brand_secondary' => '#0f172a',
        ],
    ];

    $frozen = WebsiteThemeTokens::freezeOnContent($content);

    expect($frozen['theme']['palette_locked'] ?? false)->toBeTrue()
        ->and(WebsiteThemeTokens::isComplete($frozen['theme']['tokens'] ?? []))->toBeTrue()
        ->and($frozen['brand_primary'])->toBe('#0d9488')
        ->and($frozen['theme']['tokens']['btn_primary'])->toBe('#0d9488');
});

test('enrich does not drift brand colors when palette is locked', function () {
    $content = WebsiteThemeTokens::freezeOnContent([
        'generation_mode' => 'prompt',
        'user_prompt' => 'Fashion boutique Pixxora',
        'site_name' => 'Pixxora',
        'brand_primary' => '#a33b6b',
        'layout_variety_seed' => 'seed-locked-001',
        'theme' => [
            'source' => 'ai',
            'surface' => 'light',
            'brand_secondary' => '#1e293b',
        ],
    ]);

    $before = $content['brand_primary'];
    $beforeSecondary = $content['theme']['tokens']['brand_secondary'] ?? '';

    $first = WebsiteLandingAssets::enrich($content, 'retail', (string) $content['user_prompt']);
    $second = WebsiteLandingAssets::enrich($first, 'retail', (string) $content['user_prompt']);

    expect($second['brand_primary'])->toBe($before)
        ->and($second['theme']['tokens']['brand_secondary'] ?? '')->toBe($beforeSecondary)
        ->and($second['theme']['palette_locked'] ?? false)->toBeTrue();
});

test('css variables use saved tokens not re-resolved palette', function () {
    $content = WebsiteThemeTokens::freezeOnContent([
        'generation_mode' => 'prompt',
        'user_prompt' => 'Tech SaaS platform',
        'brand_primary' => '#2563eb',
        'theme' => [
            'surface' => 'light',
            'brand_secondary' => '#0f172a',
        ],
    ]);

    $vars = WebsiteThemeTokens::cssVariablesForContent($content);

    expect($vars['--lp-brand'])->toBe('#2563eb')
        ->and($vars['--lp-btn-primary'])->toBe('#2563eb')
        ->and($vars['--lp-bg'])->toBe('#ffffff')
        ->and($vars['--lp-heading'])->toBe('#0f172a');
});

test('legacy content without tokens still exposes backward compatible css variables', function () {
    $vars = WebsiteThemeTokens::cssVariablesFromTheme([
        'brand_secondary' => '#1e293b',
        'surface' => 'light',
    ], '#c2410c');

    expect($vars)->toHaveKeys([
        '--lp-brand',
        '--lp-brand-secondary',
        '--lp-btn-primary',
        '--lp-btn-hover',
    ])
        ->and($vars['--lp-brand'])->toBe('#c2410c');
});

test('template sourced content is not forced through palette freeze', function () {
    $content = [
        'source' => 'template',
        'template_id' => 'corporate',
        'brand_primary' => '#334155',
        'theme' => ['brand_secondary' => '#0f172a'],
    ];

    $result = WebsiteThemeTokens::freezeOnContent($content);

    expect($result['theme']['palette_locked'] ?? false)->not->toBeTrue()
        ->and($result['brand_primary'])->toBe('#334155');
});

test('applyToContent passes layout variety seed when palette is not locked', function () {
    $content = [
        'generation_mode' => 'prompt',
        'user_prompt' => 'General business site',
        'site_name' => 'Acme Co',
        'layout_variety_seed' => 'variety-stable-seed',
        'brand_primary' => '#2563eb',
        'theme' => ['brand_secondary' => '#0f172a'],
    ];

    $once = WebsiteBrandPalette::applyToContent($content, 'business', $content['user_prompt']);
    $twice = WebsiteBrandPalette::applyToContent($once, 'business', $content['user_prompt']);

    expect($twice['brand_primary'])->toBe($once['brand_primary'])
        ->and($twice['theme']['brand_secondary'])->toBe($once['theme']['brand_secondary']);
});