<?php

use Illuminate\Support\Facades\Log;
use Modules\AppWebsiteBuilder\Support\WebsiteDesignQualityGate;
use Modules\AppWebsiteBuilder\Support\WebsiteThemeTokens;

test('contrast gate leaves passing tokens unchanged', function () {
    Log::spy();

    $base = WebsiteThemeTokens::freezeOnContent([
        'design_version' => 2,
        'generation_mode' => 'prompt',
        'user_prompt' => 'Test',
        'brand_primary' => '#1d4ed8',
        'theme' => [
            'surface' => 'light',
            'card_style' => 'bordered',
            'cta_style' => 'rounded',
            'section_rhythm' => 'default',
            'font_pair' => 'inter',
            'brand_secondary' => '#0f172a',
        ],
    ]);

    $before = $base['theme']['tokens']['text'];

    $result = WebsiteDesignQualityGate::applyTokenContrast($base);

    expect($result['theme']['tokens']['text'])->toBe($before)
        ->and($result['theme']['quality_fixes'] ?? null)->toBeNull();
    Log::shouldNotHaveReceived('warning');
});

test('contrast gate fixes failing text contrast on light background', function () {
    Log::spy();

    $payload = [
        'design_version' => 2,
        'theme' => [
            'tokens' => [
                'brand_primary' => '#1e3a8a',
                'brand_secondary' => '#0f172a',
                'accent' => '#3b82f6',
                'background' => '#ffffff',
                'surface' => '#f8fafc',
                'heading' => '#cbd5e1',
                'text' => '#e2e8f0',
                'border' => '#e2e8f0',
                'link' => '#93c5fd',
                'link_hover' => '#60a5fa',
                'btn_primary' => '#1e3a8a',
                'btn_primary_text' => '#ffffff',
                'btn_secondary' => '#f1f5f9',
                'btn_secondary_text' => '#1e3a8a',
                'btn_hover' => '#1d4ed8',
                'btn_active' => '#1e40af',
            ],
            'palette_locked' => true,
        ],
    ];

    $result = WebsiteDesignQualityGate::applyTokenContrast($payload);

    expect(WebsiteDesignQualityGate::contrastRatio(
        (string) $result['theme']['tokens']['text'],
        '#ffffff',
    ))->toBeGreaterThanOrEqual(4.5)
        ->and($result['theme']['quality_fixes'] ?? [])->not->toBe([]);
});

test('contrast gate fixes low contrast text on dark surface', function () {
    Log::spy();

    $payload = [
        'design_version' => 2,
        'generation_mode' => 'prompt',
        'brand_primary' => '#1e3a8a',
        'theme' => [
            'tokens' => [
                'brand_primary' => '#1e3a8a',
                'brand_secondary' => '#0f172a',
                'accent' => '#3b82f6',
                'background' => '#0f172a',
                'surface' => '#1e293b',
                'heading' => '#0f172a',
                'text' => '#1e293b',
                'border' => '#334155',
                'link' => '#1e3a8a',
                'link_hover' => '#1d4ed8',
                'btn_primary' => '#1e3a8a',
                'btn_primary_text' => '#0f172a',
                'btn_secondary' => '#1e293b',
                'btn_secondary_text' => '#1e3a8a',
                'btn_hover' => '#1d4ed8',
                'btn_active' => '#1e40af',
            ],
            'palette_locked' => true,
        ],
    ];

    $result = WebsiteDesignQualityGate::applyTokenContrast($payload);

    expect(WebsiteDesignQualityGate::contrastRatio(
        (string) $result['theme']['tokens']['text'],
        (string) $result['theme']['tokens']['background'],
    ))->toBeGreaterThanOrEqual(4.5)
        ->and($result['theme']['quality_fixes'] ?? [])->not->toBe([]);
    Log::shouldHaveReceived('warning');
});

test('contrast gate is skipped for non v2 sites', function () {
    $payload = WebsiteDesignQualityGate::applyTokenContrast([
        'generation_mode' => 'prompt',
        'theme' => ['tokens' => ['text' => '#111111']],
    ]);

    expect($payload['theme']['tokens']['text'])->toBe('#111111');
});

test('content quality sets compact hero and section headline fallback', function () {
    Log::spy();

    $long = str_repeat('Word ', 20);

    $content = WebsiteDesignQualityGate::applyContentQuality([
        'design_version' => 2,
        'structure_driven' => true,
        'site_name' => 'Acme',
        'structured_sections' => [
            'home' => [
                ['type' => 'hero', 'headline' => $long],
                ['type' => 'about', 'headline' => ''],
            ],
        ],
        'sections' => [],
        'theme' => [],
    ]);

    expect($content['hero_headline_density'] ?? null)->toBe('compact')
        ->and($content['structured_sections']['home'][1]['headline'])->toBe(__('About us'))
        ->and($content['theme']['quality_fixes'] ?? [])->not->toBe([]);
});