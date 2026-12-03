<?php

use Illuminate\Support\Facades\View;
use Modules\AppWebsiteBuilder\Support\WebsiteContentLanguage;
use Modules\AppWebsiteBuilder\Support\WebsiteDesignPhase3;
use Modules\AppWebsiteBuilder\Support\WebsiteDesignPhase4;
use Modules\AppWebsiteBuilder\Support\WebsiteDesignPhase5;
use Modules\AppWebsiteBuilder\Support\WebsiteDesignV4Prompt;
use Modules\AppWebsiteBuilder\Support\WebsiteDesignV5Prompt;
use Modules\AppWebsiteBuilder\Support\WebsiteSectionContentSchemas;

beforeEach(function () {
    config([
        'website_builder.design_v2' => true,
        'website_builder.design_v2_phase3' => true,
        'website_builder.design_v2_phase4' => true,
        'website_builder.design_v2_phase5' => false,
        'website_builder.content_languages' => 'en',
    ]);
});

test('phase 5 marker is boolean design_phase5 and keeps phase 3 and 4 markers', function () {
    config(['website_builder.design_v2_phase5' => true]);

    $marked = WebsiteDesignPhase5::applyGenerationMarker(['design_version' => 2]);
    $marked = WebsiteDesignPhase4::applyGenerationMarker($marked);
    $marked = WebsiteDesignPhase3::applyGenerationMarker($marked);

    expect($marked['design_phase5'] ?? null)->toBeTrue()
        ->and($marked['design_phase4'] ?? null)->toBeTrue()
        ->and($marked['design_phase'] ?? null)->toBe(3);
});

test('website builder config default enables phase 5', function () {
  $config = file_get_contents(base_path('modules/AppWebsiteBuilder/config/website_builder.php'));

  expect($config)->toContain("env('WEBSITE_BUILDER_PHASE_5', true)");
});

test('phase 5 marker off does not strip existing marker on content', function () {
    config(['website_builder.design_v2_phase5' => false]);

    $content = ['design_version' => 2, 'design_phase5' => true];
    $reapply = WebsiteDesignPhase5::applyGenerationMarker($content);

    expect($reapply['design_phase5'] ?? null)->toBeTrue();
});

test('configured content languages default to english only', function () {
    expect(WebsiteContentLanguage::configuredAllowed())->toBe(['en'])
        ->and(WebsiteContentLanguage::isConfiguredEnglishOnly())->toBeTrue();
});

test('phase 5 english only stores content_language en', function () {
    config(['website_builder.design_v2_phase5' => true]);

    $payload = WebsiteDesignPhase5::applyGenerationMarker(['design_version' => 2]);
    $payload = WebsiteDesignPhase4::applyGenerationMarker($payload);

    expect(WebsiteDesignPhase5::contentHasPhase5($payload))->toBeTrue();

    $payload['content_language'] = WebsiteContentLanguage::resolveForPhase5('es');

    expect($payload['content_language'])->toBe('en');
});

test('spanish brief on phase 5 generation gets english instruction in section prompt', function () {
    config(['website_builder.design_v2_phase5' => true]);

    $prompt = WebsiteSectionContentSchemas::userPromptForSection(
        'Acme',
        'Breve en español para una empresa de limpieza.',
        'home',
        'Home',
        'about',
        [],
        '{}',
        true,
    );

    expect($prompt)->toContain(WebsiteContentLanguage::phase5EnglishOnlyPromptRule())
        ->and($prompt)->not->toContain(WebsiteContentLanguage::languagePromptRule());
});

test('phase 4 sites without phase 5 marker keep old language rule in section prompt', function () {
    config(['website_builder.design_v2_phase5' => false]);

    $prompt = WebsiteSectionContentSchemas::userPromptForSection(
        'Acme',
        'Brief',
        'home',
        'Home',
        'about',
        [],
        '{}',
        true,
    );

    expect($prompt)->toContain(WebsiteContentLanguage::languagePromptRule())
        ->and($prompt)->not->toContain('even if the owner brief is written in another language');
});

test('phase 5 shell addendum uses english rule when config is en only', function () {
    config(['website_builder.design_v2_phase5' => true]);

    $addendum = WebsiteDesignV5Prompt::shellAddendum();

    expect($addendum)->toContain(WebsiteContentLanguage::phase5EnglishOnlyPromptRule())
        ->and($addendum)->toContain('content_language set to "en"');
});

test('phase 4 shell addendum unchanged when phase 5 config is off', function () {
    expect(WebsiteDesignV4Prompt::shellAddendum())->toContain(WebsiteContentLanguage::languagePromptRule());
});

test('phase 3 content without phase 5 marker is unchanged by phase 5 class', function () {
    $content = [
        'design_version' => 2,
        'design_phase' => 3,
        'design_phase4' => true,
    ];

    expect(WebsiteDesignPhase3::contentHasPhase3($content))->toBeTrue()
        ->and(WebsiteDesignPhase4::contentHasPhase4($content))->toBeTrue()
        ->and(WebsiteDesignPhase5::contentHasPhase5($content))->toBeFalse();
});

test('published theme head omits app favicon when skipAppFavicon is true', function () {
    $html = View::make(theme_view('partials.head', 'app'), [
        'title' => 'Acme',
        'skipAppFavicon' => true,
    ])->render();

    expect($html)->not->toContain('rel="icon"')
        ->and($html)->not->toContain('rel="apple-touch-icon"');
});

test('published theme head keeps app favicon by default', function () {
    $html = View::make(theme_view('partials.head', 'app'), [
        'title' => 'Acme',
    ])->render();

    expect($html)->toContain('rel="icon"')
        ->and($html)->toContain('rel="apple-touch-icon"');
});

test('page head meta adds business apple touch icon when requested', function () {
    $html = View::make('appwebsitebuilder::partials.landing.page-head-meta', [
        'skipTitle' => true,
        'businessAppleTouchIcon' => true,
        'pageHeadMeta' => [
            'title' => 'Acme',
            'description' => 'Tagline',
            'og_image' => '',
            'favicon' => 'https://cdn.example/logo.png',
            'hero_preload' => '',
        ],
    ])->render();

    expect($html)->toContain('rel="icon"')
        ->and($html)->toContain('rel="apple-touch-icon"')
        ->and($html)->toContain('https://cdn.example/logo.png');
});