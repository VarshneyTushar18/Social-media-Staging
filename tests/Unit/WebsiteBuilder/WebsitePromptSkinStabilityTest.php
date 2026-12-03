<?php

use Modules\AppWebsiteBuilder\Support\WebsiteAiLayout;
use Modules\AppWebsiteBuilder\Support\WebsitePromptSkinStability;
use Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan;

test('resolve stores skin on new prompt layout config', function () {
    $layout = WebsiteAiLayout::resolve([], 'local bakery', 'Artisan bakery with fresh bread daily');

    expect($layout['skin'] ?? null)->not->toBe('')
        ->and(WebsiteAiLayout::readStoredSkin($layout))->toBe($layout['skin'])
        ->and(in_array($layout['skin'], WebsiteAiLayout::allowedSkins(), true))->toBeTrue();
});

test('backfill does not overwrite an existing stored skin', function () {
    $layout = [
        'skin' => 'luxury',
        'global' => [
            'nav' => 'light',
            'hero' => 'split',
            'services' => 'icon-row',
        ],
        'pages' => [
            WebsiteWizardPagePlan::PAGE_SERVICES => ['services' => 'feature-list'],
        ],
    ];

    $content = [
        'generation_mode' => 'prompt',
        'user_prompt' => 'luxury spa wellness',
        'layout_config' => $layout,
        'theme' => ['brand_secondary' => '#112233', 'surface' => 'light'],
    ];

    $beforeTheme = $content['theme'];
    $beforePages = $content['layout_config']['pages'];

    $result = WebsitePromptSkinStability::backfillGeneratedContent($content, 'Spa');

    expect($result['changed'])->toBeFalse()
        ->and($result['skin'])->toBe('luxury')
        ->and(WebsiteAiLayout::readStoredSkin($result['content']['layout_config']))->toBe('luxury')
        ->and($result['content']['layout_config']['pages'])->toBe($beforePages)
        ->and($result['content']['theme'])->toBe($beforeTheme);
});

test('legacy prompt site without skin persists inferred skin on backfill', function () {
    $prompt = 'Creative design agency portfolio photography';
    $siteType = 'Studio Collective';

    $content = [
        'generation_mode' => 'prompt',
        'source' => 'ai',
        'user_prompt' => $prompt,
        'layout_config' => [
            'global' => [
                'nav' => 'light',
                'hero' => 'split',
                'about' => 'split',
                'services' => 'icon-row',
                'highlights' => 'icon-cards',
                'faq' => 'accordion',
                'contact' => 'gradient',
            ],
            'pages' => [],
        ],
    ];

    $expectedSkin = WebsiteAiLayout::inferSkin($prompt, $siteType);

    $first = WebsitePromptSkinStability::backfillGeneratedContent($content, $siteType);
    $second = WebsitePromptSkinStability::backfillGeneratedContent($first['content'], $siteType);

    expect($first['changed'])->toBeTrue()
        ->and($first['skin'])->toBe($expectedSkin)
        ->and(WebsiteAiLayout::readStoredSkin($first['content']['layout_config']))->toBe($expectedSkin)
        ->and($second['changed'])->toBeFalse()
        ->and($second['skin'])->toBe($expectedSkin);
});

test('repeated normalization leaves skin unchanged', function () {
    $content = [
        'generation_mode' => 'prompt',
        'user_prompt' => 'corporate law firm attorneys',
        'layout_config' => [
            'global' => ['nav' => 'light', 'hero' => 'banner'],
        ],
    ];

    $once = WebsitePromptSkinStability::backfillGeneratedContent($content, 'Law');
    $twice = WebsitePromptSkinStability::backfillGeneratedContent($once['content'], 'Law');

    expect($once['skin'])->toBe($twice['skin'])
        ->and(WebsiteAiLayout::readStoredSkin($twice['content']['layout_config']))->toBe($once['skin']);
});

test('page-specific layout overrides survive skin backfill', function () {
    $content = [
        'generation_mode' => 'prompt',
        'user_prompt' => 'software saas platform',
        'layout_config' => [
            'global' => ['nav' => 'dark', 'hero' => 'center'],
            'pages' => [
                WebsiteWizardPagePlan::PAGE_ABOUT => ['page_intro' => 'banner'],
                WebsiteWizardPagePlan::PAGE_SERVICES => ['services' => 'feature-list', 'services_cta' => 'split'],
            ],
        ],
    ];

    $result = WebsitePromptSkinStability::backfillGeneratedContent($content, 'SaaS Co');

    $resolved = WebsiteAiLayout::resolveForPage(
        $result['content']['layout_config'],
        WebsiteWizardPagePlan::PAGE_SERVICES,
        true,
    );

    expect($resolved['services'])->toBe('feature-list')
        ->and($resolved['services_cta'])->toBe('split')
        ->and($resolved['skin'])->toBe($result['skin']);
});

test('template website content is not backfilled', function () {
    $content = [
        'source' => 'template',
        'template_id' => 'classic-business',
        'layout_config' => [
            'skin' => 'corporate',
            'nav' => 'light',
        ],
    ];

    $result = WebsitePromptSkinStability::backfillGeneratedContent($content, 'Business');

    expect($result['changed'])->toBeFalse()
        ->and(WebsitePromptSkinStability::needsSkinBackfill($content))->toBeFalse();
});

test('manual ai content without prompt mode still treated as prompt when user_prompt filled', function () {
    $content = [
        'source' => 'ai',
        'user_prompt' => 'local restaurant',
        'layout_config' => ['global' => ['nav' => 'light']],
    ];

    expect(WebsitePromptSkinStability::isPromptGeneratedWebsite($content))->toBeTrue();

    $result = WebsitePromptSkinStability::backfillGeneratedContent($content, 'Restaurant');

    expect($result['changed'])->toBeTrue()
        ->and($result['skin'])->not->toBeNull();
});

test('frozen theme tokens are untouched by skin backfill', function () {
    $theme = [
        'brand_secondary' => '#445566',
        'surface' => 'cool',
        'heading_weight' => 'semibold',
        'source' => 'ai',
    ];

    $content = [
        'generation_mode' => 'prompt',
        'user_prompt' => 'yoga wellness studio',
        'layout_config' => ['global' => ['hero' => 'overlap']],
        'theme' => $theme,
        'brand_primary' => '#aabbcc',
    ];

    $result = WebsitePromptSkinStability::backfillGeneratedContent($content, 'Wellness');

    expect($result['content']['theme'])->toBe($theme)
        ->and($result['content']['brand_primary'])->toBe('#aabbcc');
});