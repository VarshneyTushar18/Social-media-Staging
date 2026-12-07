<?php

use Modules\AppWebsiteBuilder\Models\WebsiteSite;
use Modules\AppWebsiteBuilder\Support\WebsiteAiLayout;
use Modules\AppWebsiteBuilder\Support\WebsiteCompositionRender;
use Modules\AppWebsiteBuilder\Support\WebsiteDesignDiversity;
use Modules\AppWebsiteBuilder\Support\WebsiteDesignIntent;
use Modules\AppWebsiteBuilder\Support\WebsiteLandingHtmlExporter;
use Modules\AppWebsiteBuilder\Support\WebsiteTypographyMood;

/**
 * P1 Stage 8 — audit helpers (code inspection + simulated shells; not live AI or browser).
 */

test('p1 diversity compositions are allow listed and have layout partials', function () {
    $baseline = WebsiteAiLayout::baselineAllowedVariants();

    $p1Checks = [
        'heroes/split-asymmetric.blade.php',
        'heroes/fullscreen-overlay.blade.php',
        'services/layouts/zigzag-rows.blade.php',
        'services/layouts/editorial-rows.blade.php',
        'about/layouts/asymmetric-editorial.blade.php',
        'about/layouts/full-bleed-image.blade.php',
        'highlights/layouts/mosaic.blade.php',
        'highlights/layouts/quote-wall.blade.php',
        'faq/layouts/side-by-side.blade.php',
        'faq/layouts/sticky-toc.blade.php',
        'contact/layouts/split-immersive.blade.php',
        'contact/layouts/editorial-contact.blade.php',
        'nav/layouts/centered-logo.blade.php',
        'nav/layouts/overlay-hero.blade.php',
    ];

    foreach ($p1Checks as $relative) {
        expect(file_exists(base_path('modules/AppWebsiteBuilder/Resources/views/partials/landing/'.$relative)))
            ->toBeTrue("Missing {$relative}");
    }

    foreach ([
        'fullscreen-overlay',
        'split-asymmetric',
        'zigzag-rows',
        'editorial-rows',
        'centered-logo',
        'overlay-hero',
        'sticky-toc',
        'split-immersive',
    ] as $key) {
        expect(
            $baseline['hero'] ?? $baseline['services'] ?? $baseline['nav'] ?? $baseline['faq'] ?? $baseline['contact'] ?? [],
        )->not->toBeEmpty();
    }

    expect($baseline['hero'])->toContain('fullscreen-overlay', 'split-asymmetric')
        ->and($baseline['nav'])->toContain('centered-logo', 'overlay-hero')
        ->and(WebsiteTypographyMood::allowedMoods())->toHaveCount(6);
});

test('same industry simulated shells produce distinct design fingerprints and layouts', function () {
    config(['website_builder.design_diversity' => true]);

    $briefs = [
        'enterprise' => [
            'prompt' => 'Premium enterprise technology consultancy for Fortune 500 CIOs. Refined, authoritative, minimal chrome.',
            'layout' => [
                'nav' => 'editorial-asymmetric',
                'hero' => 'split-asymmetric',
                'about' => 'asymmetric-editorial',
                'services' => 'editorial-rows',
                'highlights' => 'quote-wall',
                'faq' => 'side-by-side',
                'contact' => 'editorial-contact',
                'skin' => 'corporate',
            ],
            'intent' => [
                'composition_profile' => 'editorial',
                'typography_mood' => 'elegant-display',
            ],
            'seed' => 'tech-enterprise-a',
        ],
        'ai_startup' => [
            'prompt' => 'Bold futuristic AI startup with neon energy and immersive product storytelling.',
            'layout' => [
                'nav' => 'overlay-hero',
                'hero' => 'fullscreen-overlay',
                'about' => 'full-bleed-image',
                'services' => 'zigzag-rows',
                'highlights' => 'mosaic',
                'faq' => 'sticky-toc',
                'contact' => 'split-immersive',
                'skin' => 'saas',
            ],
            'intent' => [
                'composition_profile' => 'immersive',
                'typography_mood' => 'condensed-bold',
            ],
            'seed' => 'tech-startup-b',
        ],
        'it_services' => [
            'prompt' => 'Trustworthy regional IT services company. Calm, dependable, no hype.',
            'layout' => [
                'nav' => 'centered-logo',
                'hero' => 'center',
                'about' => 'split',
                'services' => 'icon-row',
                'highlights' => 'list-check',
                'faq' => 'accordion',
                'contact' => 'light-split',
                'skin' => 'corporate',
            ],
            'intent' => [
                'composition_profile' => 'minimal',
                'typography_mood' => 'neutral-sans',
            ],
            'seed' => 'tech-it-c',
        ],
    ];

    $fingerprints = [];
    $layoutSlices = [];

    foreach ($briefs as $key => $case) {
        $shell = [
            'layout' => $case['layout'],
            'design_intent' => $case['intent'],
        ];
        $bundle = WebsiteDesignIntent::normalizeFromShell($shell, $case['layout']);
        $resolved = WebsiteAiLayout::resolve(
            $bundle['layout_input'],
            'technology company',
            $case['prompt'],
            $case['seed'],
            true,
            true,
        );

        $fingerprints[$key] = $bundle['design_fingerprint'];
        $layoutSlices[$key] = [
            'hero' => $resolved['hero'] ?? '',
            'nav' => $resolved['nav'] ?? '',
            'services' => $resolved['services'] ?? '',
            'typography_mood' => $bundle['design_intent']['typography_mood'] ?? '',
        ];
    }

    expect(count(array_unique($fingerprints)))->toBe(3)
        ->and($layoutSlices['enterprise']['hero'])->toBe('split-asymmetric')
        ->and($layoutSlices['ai_startup']['hero'])->toBe('fullscreen-overlay')
        ->and($layoutSlices['it_services']['nav'])->toBe('centered-logo')
        ->and($layoutSlices['enterprise']['typography_mood'])->toBe('elegant-display')
        ->and($layoutSlices['ai_startup']['typography_mood'])->toBe('condensed-bold');
});

test('design diversity data survives export html rendering path', function () {
    config(['website_builder.design_diversity' => true]);

    $content = [
        'design_version' => 2,
        'design_diversity' => true,
        'generation_mode' => 'prompt',
        'source' => 'ai',
        'site_name' => 'Export Audit Co',
        'brand_primary' => '#2563eb',
        'design_intent' => [
            'composition_profile' => 'immersive',
            'typography_mood' => 'tech-mono',
        ],
        'theme' => ['font_pair' => 'tech', 'surface' => 'light', 'source' => 'ai'],
        'layout_config' => [
            'template_key' => 'ai-prompt',
            'skin' => 'saas',
            'hero' => 'fullscreen-overlay',
            'nav' => 'overlay-hero',
            'about' => 'stack',
            'services' => 'zigzag-rows',
            'highlights' => 'mosaic',
            'faq' => 'sticky-toc',
            'contact' => 'split-immersive',
            'sections' => WebsiteAiLayout::canonicalBodySectionOrder(),
        ],
        'hero' => ['headline' => 'Ship faster', 'subheadline' => 'IT that works', 'cta_text' => 'Contact'],
        'about' => ['headline' => 'About', 'body' => 'Body'],
        'services' => ['headline' => 'Services', 'items' => [['title' => 'S1', 'description' => 'D1']]],
        'highlights' => ['headline' => 'Why us', 'items' => [['title' => 'H1', 'description' => 'X']]],
        'faq' => ['items' => [['question' => 'Q', 'answer' => 'A']]],
        'contact' => ['headline' => 'Contact', 'body' => 'Reach us'],
        'pages' => [
            ['slug' => 'home', 'sections' => ['hero', 'about', 'services', 'highlights', 'faq', 'contact']],
        ],
    ];

    $site = new WebsiteSite([
        'name' => 'Export Audit Co',
        'site_type' => 'technology',
    ]);

    $html = WebsiteLandingHtmlExporter::forSite($site, $content, 'home');

    expect($html)->toContain('lp-design-diversity-render')
        ->and($html)->toContain('lp-typography-mood-tech-mono')
        ->and($html)->toContain('--lp-type-h1-tracking')
        ->and($html)->toContain('lp-design-diversity-render :where(h1)')
        ->and($html)->toContain('lp-hero-fullscreen');
});

test('without design diversity marker render helpers stay inert', function () {
    $content = [
        'design_version' => 2,
        'generation_mode' => 'prompt',
        'design_intent' => ['typography_mood' => 'tech-mono'],
        'theme' => ['font_pair' => 'inter'],
        'layout_config' => ['hero' => 'split'],
    ];

    expect(WebsiteCompositionRender::modifierBodyClasses($content, true))->toBe([])
        ->and(WebsiteCompositionRender::typographyCssVariables($content, true))->toBe([])
        ->and(WebsiteDesignDiversity::contentHasDiversity($content))->toBeFalse();
});

test('all typography moods expose css variable presets', function () {
    foreach (WebsiteTypographyMood::allowedMoods() as $mood) {
        $vars = WebsiteTypographyMood::cssVariablesForMood($mood);
        expect($vars)->not->toBeEmpty()
            ->and($vars)->toHaveKey('--lp-type-body-max');
    }
});