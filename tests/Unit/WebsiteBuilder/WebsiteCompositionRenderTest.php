<?php

use Illuminate\Support\Facades\View;
use Modules\AppWebsiteBuilder\Support\WebsiteAiLayout;
use Modules\AppWebsiteBuilder\Support\WebsiteCompositionRender;
use Modules\AppWebsiteBuilder\Support\WebsiteDesignDiversity;

test('allowed hero structures include fullscreen overlay in baseline layout', function () {
    expect(WebsiteAiLayout::baselineAllowedVariants()['hero'])->toContain('fullscreen-overlay');
});

test('allowed hero structures include split asymmetric in baseline layout', function () {
    expect(WebsiteAiLayout::baselineAllowedVariants()['hero'])->toContain('split-asymmetric');
});

test('effective hero falls back to split for invalid layout value', function () {
    $hero = WebsiteCompositionRender::effectiveHeroStructure(
        ['design_version' => 2, 'design_diversity' => true],
        ['hero' => 'not-a-hero'],
    );

    expect($hero)->toBe('split');
});

test('effective hero resolves fullscreen overlay from layout', function () {
    $hero = WebsiteCompositionRender::effectiveHeroStructure(
        ['design_version' => 2, 'generation_mode' => 'prompt'],
        ['hero' => 'fullscreen-overlay'],
    );

    expect($hero)->toBe('fullscreen-overlay');
});

test('effective hero resolves split asymmetric from layout', function () {
    $hero = WebsiteCompositionRender::effectiveHeroStructure(
        ['design_version' => 2, 'generation_mode' => 'prompt'],
        ['hero' => 'split-asymmetric'],
    );

    expect($hero)->toBe('split-asymmetric');
});

test('composition profile asymmetric does not imply split asymmetric hero', function () {
    $hero = WebsiteCompositionRender::effectiveHeroStructure(
        [
            'design_version' => 2,
            'design_diversity' => true,
            'design_intent' => ['composition_profile' => 'asymmetric'],
        ],
        ['hero' => 'split'],
    );

    expect($hero)->toBe('split');
});

test('diversity modifiers empty without design diversity marker', function () {
    $classes = WebsiteCompositionRender::modifierBodyClasses([
        'design_version' => 2,
        'generation_mode' => 'prompt',
        'design_intent' => ['composition_profile' => 'immersive'],
    ], true);

    expect($classes)->toBe([]);
});

test('diversity modifiers apply validated design intent only', function () {
    $classes = WebsiteCompositionRender::modifierBodyClasses([
        'design_version' => 2,
        'design_diversity' => true,
        'generation_mode' => 'prompt',
        'design_intent' => [
            'composition_profile' => 'immersive',
            'typography_mood' => 'condensed-bold',
        ],
    ], true);

    expect($classes)->toContain('lp-design-diversity-render')
        ->and($classes)->toContain('lp-composition-profile-immersive')
        ->and($classes)->toContain('lp-typography-mood-condensed-bold');
});

test('legacy split hero markup preserved after router refactor', function () {
    $html = View::make('appwebsitebuilder::partials.landing.hero', [
        'layout' => ['hero' => 'split', 'skin' => 'modern'],
        'heroComposition' => 'split',
        'content' => ['generation_mode' => 'prompt', 'design_version' => 2],
        'hero' => ['headline' => 'Headline', 'subheadline' => 'Sub', 'cta_text' => 'Go'],
        'siteName' => 'Acme',
        'tagline' => 'Welcome',
        'heroBackgroundImage' => '',
        'heroFeatureImage' => '',
        'heroHeadlineCompact' => false,
        'imageFallbacks' => ['hero' => '', 'feature' => ''],
        'visualSkin' => 'modern',
    ])->render();

    expect($html)->toContain('id="home"')
        ->and($html)->toContain('lp-grid-2')
        ->and($html)->toContain('href="#contact"')
        ->and($html)->toContain('Headline')
        ->and($html)->not->toContain('lp-hero-fullscreen');
});

test('split asymmetric hero uses asymmetric grid not symmetric lp-grid-2', function () {
    $html = View::make('appwebsitebuilder::partials.landing.hero', [
        'layout' => ['hero' => 'split-asymmetric', 'skin' => 'modern'],
        'heroComposition' => 'split-asymmetric',
        'content' => ['generation_mode' => 'prompt', 'design_version' => 2],
        'hero' => ['headline' => 'Editorial', 'subheadline' => 'Angle', 'cta_text' => 'Book'],
        'siteName' => 'Acme',
        'tagline' => 'Studio',
        'heroBackgroundImage' => '',
        'heroFeatureImage' => 'https://cdn.example.test/feature.jpg',
        'heroHeadlineCompact' => false,
        'imageFallbacks' => ['feature' => ''],
        'visualSkin' => 'modern',
    ])->render();

    expect($html)->toContain('id="home"')
        ->and($html)->toContain('lp-hero-asymmetric')
        ->and($html)->toContain('lp-hero-asymmetric-img')
        ->and($html)->toContain('href="#contact"')
        ->and($html)->toContain('Book')
        ->and($html)->not->toContain('lp-grid-2');
});

test('split asymmetric hero renders without feature image', function () {
    $html = View::make('appwebsitebuilder::partials.landing.hero', [
        'layout' => ['hero' => 'split-asymmetric', 'skin' => 'modern'],
        'heroComposition' => 'split-asymmetric',
        'content' => ['generation_mode' => 'prompt', 'design_version' => 2],
        'hero' => ['headline' => 'No image', 'cta_text' => 'Go'],
        'siteName' => 'Acme',
        'tagline' => '',
        'heroBackgroundImage' => '',
        'heroFeatureImage' => '',
        'heroHeadlineCompact' => false,
        'imageFallbacks' => ['feature' => ''],
        'visualSkin' => 'modern',
    ])->render();

    expect($html)->toContain('lp-hero-asymmetric-copy')
        ->and($html)->toContain('lp-hero-asymmetric-media--empty')
        ->and($html)->not->toContain('lp-hero-asymmetric-img');
});

test('responsive css defines split asymmetric grid and mobile stack', function () {
    $css = file_get_contents(base_path('modules/AppWebsiteBuilder/Resources/views/partials/landing/responsive-styles.blade.php'));

    expect($css)->toContain('lp-hero-asymmetric-shell')
        ->and($css)->toContain('grid-template-columns: minmax(0, 5fr) minmax(0, 7fr)')
        ->and($css)->toContain('@container lp (max-width: 47.99rem)')
        ->and($css)->toContain('overflow: hidden');
});

test('export safelist includes split asymmetric hero classes', function () {
    $safelist = file_get_contents(base_path('modules/AppWebsiteBuilder/export-build/landing-export.safelist.css'));

    expect($safelist)->toContain('lp-hero-style-split-asymmetric')
        ->and($safelist)->toContain('lp-hero-asymmetric');
});

test('normalize compositions accepts split asymmetric hero', function () {
    $compositions = \Modules\AppWebsiteBuilder\Support\WebsiteDesignIntent::normalizeCompositions([
        'hero' => 'split-asymmetric',
    ]);

    expect($compositions['hero'] ?? null)->toBe('split-asymmetric');
});

test('design diversity prompt documents split asymmetric hero', function () {
    $addendum = \Modules\AppWebsiteBuilder\Support\WebsiteDesignDiversityPrompt::shellAddendum();

    expect($addendum)->toContain('split-asymmetric')
        ->and($addendum)->toContain('composition_profile asymmetric is separate');
});

test('fullscreen overlay hero renders distinct structure', function () {
    $html = View::make('appwebsitebuilder::partials.landing.hero', [
        'layout' => ['hero' => 'fullscreen-overlay', 'skin' => 'modern'],
        'heroComposition' => 'fullscreen-overlay',
        'content' => ['generation_mode' => 'prompt', 'design_version' => 2, 'design_diversity' => true],
        'hero' => ['headline' => 'Immersive', 'subheadline' => 'Story', 'cta_text' => 'Start'],
        'siteName' => 'Acme',
        'tagline' => 'Tag',
        'heroBackgroundImage' => 'https://cdn.example.test/hero.jpg',
        'heroBgFit' => 'cover',
        'heroBgObjectPosition' => 'center center',
        'heroFeatureImage' => '',
        'heroHeadlineCompact' => false,
        'imageFallbacks' => ['hero' => ''],
        'visualSkin' => 'modern',
    ])->render();

    expect($html)->toContain('lp-hero-fullscreen')
        ->and($html)->toContain('lp-hero-style-fullscreen-overlay')
        ->and($html)->toContain('lp-hero-overlay--fullscreen')
        ->and($html)->toContain('lp-hero-fullscreen-headline')
        ->and($html)->not->toContain('lp-grid-2')
        ->and($html)->not->toContain('lp-hero-overlap');
});

test('design diversity prompt documents fullscreen overlay hero', function () {
  $addendum = \Modules\AppWebsiteBuilder\Support\WebsiteDesignDiversityPrompt::shellAddendum();

  expect($addendum)->toContain('fullscreen-overlay');
});

test('normalize compositions accepts fullscreen overlay hero', function () {
    $compositions = \Modules\AppWebsiteBuilder\Support\WebsiteDesignIntent::normalizeCompositions([
        'hero' => 'fullscreen-overlay',
    ]);

    expect($compositions['hero'] ?? null)->toBe('fullscreen-overlay');
});

test('effective about and highlights layouts sanitize unknown values', function () {
    expect(WebsiteCompositionRender::effectiveAboutLayout(['about' => 'asymmetric-editorial']))
        ->toBe('asymmetric-editorial')
        ->and(WebsiteCompositionRender::effectiveAboutLayout(['about' => 'nope']))
        ->toBe('split')
        ->and(WebsiteCompositionRender::effectiveHighlightsLayout(['highlights' => 'mosaic'], false))
        ->toBe('mosaic')
        ->and(WebsiteCompositionRender::effectiveHighlightsLayout(['highlights' => 'nope'], false))
        ->toBe('icon-cards');
});

test('effective nav layout sanitizes unknown values', function () {
    expect(WebsiteCompositionRender::effectiveNavLayout(['nav' => 'centered-logo']))
        ->toBe('centered-logo')
        ->and(WebsiteCompositionRender::effectiveNavLayout(['nav' => 'bad']))
        ->toBe('light')
        ->and(WebsiteCompositionRender::effectiveNavLayout(['nav' => 'overlay-hero']))
        ->toBe('overlay-hero');
});

test('effective faq and contact layouts sanitize unknown values', function () {
    expect(WebsiteCompositionRender::effectiveFaqLayout(['faq' => 'sticky-toc']))
        ->toBe('sticky-toc')
        ->and(WebsiteCompositionRender::effectiveFaqLayout(['faq' => 'bad']))
        ->toBe('accordion')
        ->and(WebsiteCompositionRender::effectiveContactLayout(['contact' => 'split-immersive']))
        ->toBe('split-immersive')
        ->and(WebsiteCompositionRender::effectiveContactLayout(['contact' => 'bad']))
        ->toBe('gradient');
});

test('export safelist includes stage 6 navigation layout classes', function () {
    $safelist = file_get_contents(base_path('modules/AppWebsiteBuilder/export-build/landing-export.safelist.css'));

    expect($safelist)->toContain('lp-nav-layout-centered-logo')
        ->and($safelist)->toContain('lp-nav-layout-overlay-hero');
});

test('export safelist includes faq and contact stage 5b layout classes', function () {
    $safelist = file_get_contents(base_path('modules/AppWebsiteBuilder/export-build/landing-export.safelist.css'));

    expect($safelist)->toContain('lp-faq-layout-side-by-side')
        ->and($safelist)->toContain('lp-faq-sticky-toc')
        ->and($safelist)->toContain('lp-contact-layout-split-immersive')
        ->and($safelist)->toContain('lp-contact-editorial');
});

test('effective services layout sanitizes unknown values to image cards', function () {
    expect(WebsiteCompositionRender::effectiveServicesLayout(['services' => 'zigzag-rows'], false))
        ->toBe('zigzag-rows')
        ->and(WebsiteCompositionRender::effectiveServicesLayout(['services' => 'nope'], false))
        ->toBe('image-cards');
});

test('landing site includes diversity styles hook when diversity render active', function () {
    $path = base_path('modules/AppWebsiteBuilder/Resources/views/partials/landing-site.blade.php');

    expect(file_get_contents($path))->toContain('v2-composition-diversity-styles')
        ->and(file_get_contents($path))->toContain('WebsiteCompositionRender::modifierBodyClasses');
});