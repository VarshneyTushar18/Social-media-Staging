<?php

use Modules\AppWebsiteBuilder\Support\WebsitePromptImagePipeline;
use Modules\AppWebsiteBuilder\Support\WebsiteStructurePlan;
use Modules\AppWebsiteBuilder\Support\WebsiteStructuredLandingImages;
use Modules\AppWebsiteBuilder\Support\WebsiteStructuredSiteAssembler;
use Modules\AppWebsiteBuilder\Support\WebsiteWizardPagePlan;

/**
 * @return array{pages: list<array<string, mixed>>}
 */
function landingImagesStructurePlan(): array
{
    return WebsiteStructurePlan::normalizeFromAiPayload([
        'pages' => [
            [
                'name' => 'Home',
                'slug' => 'home',
                'sections' => [
                    ['name' => 'Hero', 'type' => 'hero', 'order' => 1, 'source' => 'ai_suggested'],
                    ['name' => 'About preview', 'type' => 'about', 'order' => 2, 'source' => 'ai_suggested'],
                    ['name' => 'Contact prompt', 'type' => 'contact', 'order' => 3, 'source' => 'ai_suggested'],
                ],
            ],
            [
                'name' => 'About',
                'slug' => 'about',
                'sections' => [
                    ['name' => 'About', 'type' => 'about', 'order' => 1, 'source' => 'ai_suggested'],
                ],
            ],
            [
                'name' => 'Contact',
                'slug' => 'contact',
                'sections' => [
                    ['name' => 'Contact', 'type' => 'contact', 'order' => 1, 'source' => 'ai_suggested'],
                ],
            ],
        ],
    ]);
}

/**
 * @return array<string, mixed>
 */
function landingImagesPreFinalizeContent(): array
{
    return [
        'structure_driven' => true,
        'use_ai_images' => true,
        'user_prompt' => 'Tech business site.',
        'site_logo_declined' => true,
        'hero_image_url' => 'https://cdn.test/hero-bg.png',
        'sections' => [
            [
                'type' => 'hero',
                'structure_slot' => 'home:hero:1',
                'generation_status' => 'completed',
            ],
            [
                'type' => 'about',
                'structure_slot' => 'home:about:2',
                'generation_status' => 'completed',
                'image_url' => 'https://cdn.test/about.png',
            ],
            [
                'type' => 'contact',
                'structure_slot' => 'home:contact:3',
                'generation_status' => 'completed',
                'image_url' => 'https://cdn.test/contact.png',
            ],
        ],
        'structured_sections' => [
            'home' => [
                [
                    'type' => 'hero',
                    'structure_slot' => 'home:hero:1',
                    'generation_status' => 'completed',
                ],
                [
                    'type' => 'about',
                    'structure_slot' => 'home:about:2',
                    'generation_status' => 'completed',
                ],
                [
                    'type' => 'contact',
                    'structure_slot' => 'home:contact:3',
                    'generation_status' => 'completed',
                ],
            ],
            'about' => [
                [
                    'type' => 'about',
                    'structure_slot' => 'about:about:1',
                    'generation_status' => 'completed',
                ],
            ],
            'contact' => [
                [
                    'type' => 'contact',
                    'structure_slot' => 'contact:contact:1',
                    'generation_status' => 'completed',
                ],
            ],
        ],
        'completed_section_slots' => [
            'home:about:2' => [
                'type' => 'about',
                'structure_slot' => 'home:about:2',
                'generation_status' => 'completed',
            ],
            'about:about:1' => [
                'type' => 'about',
                'structure_slot' => 'about:about:1',
                'generation_status' => 'completed',
            ],
            'contact:contact:1' => [
                'type' => 'contact',
                'structure_slot' => 'contact:contact:1',
                'generation_status' => 'completed',
            ],
        ],
    ];
}

test('hero image survives finalizeMultiPage', function (): void {
    $plan = landingImagesStructurePlan();
    $final = WebsiteStructuredSiteAssembler::finalizeMultiPage(
        landingImagesPreFinalizeContent(),
        $plan,
        [WebsiteWizardPagePlan::PAGE_HOME, WebsiteWizardPagePlan::PAGE_ABOUT, WebsiteWizardPagePlan::PAGE_CONTACT],
    );

    expect($final['hero_image_url'])->toBe('https://cdn.test/hero-bg.png');
});

test('about image survives final assembly on home and about page', function (): void {
    $plan = landingImagesStructurePlan();
    $final = WebsiteStructuredSiteAssembler::finalizeMultiPage(
        landingImagesPreFinalizeContent(),
        $plan,
        [WebsiteWizardPagePlan::PAGE_HOME, WebsiteWizardPagePlan::PAGE_ABOUT, WebsiteWizardPagePlan::PAGE_CONTACT],
    );

    $homeAbout = collect($final['sections'])->firstWhere('type', 'about');
    $structuredHomeAbout = collect($final['structured_sections']['home'])->firstWhere('type', 'about');
    $structuredAboutPage = collect($final['structured_sections']['about'])->firstWhere('type', 'about');

    expect($homeAbout['image_url'] ?? null)->toBe('https://cdn.test/about.png')
        ->and($structuredHomeAbout['image_url'] ?? null)->toBe('https://cdn.test/about.png')
        ->and($structuredAboutPage['image_url'] ?? null)->toBe('https://cdn.test/about.png')
        ->and($final['pages']['about']['image_url'] ?? null)->toBe('https://cdn.test/about.png');
});

test('contact image survives final assembly including dedicated contact page', function (): void {
    $plan = landingImagesStructurePlan();
    $final = WebsiteStructuredSiteAssembler::finalizeMultiPage(
        landingImagesPreFinalizeContent(),
        $plan,
        [WebsiteWizardPagePlan::PAGE_HOME, WebsiteWizardPagePlan::PAGE_ABOUT, WebsiteWizardPagePlan::PAGE_CONTACT],
    );

    $homeContact = collect($final['sections'])->firstWhere('type', 'contact');
    $pageContact = collect($final['structured_sections']['contact'])->firstWhere('type', 'contact');

    expect($homeContact['image_url'] ?? null)->toBe('https://cdn.test/contact.png')
        ->and($pageContact['image_url'] ?? null)->toBe('https://cdn.test/contact.png')
        ->and($final['pages']['contact']['image_url'] ?? null)->toBe('https://cdn.test/contact.png');
});

test('partial image success survives assembly', function (): void {
    $content = landingImagesPreFinalizeContent();
    unset($content['sections'][1]['image_url']);
    foreach ($content['structured_sections'] as $pageKey => $sections) {
        foreach ($sections as $index => $section) {
            if (($section['type'] ?? '') === 'about') {
                unset($section['image_url']);
                $content['structured_sections'][$pageKey][$index] = $section;
            }
        }
    }

    $plan = landingImagesStructurePlan();
    $final = WebsiteStructuredSiteAssembler::finalizeMultiPage(
        $content,
        $plan,
        [WebsiteWizardPagePlan::PAGE_HOME, WebsiteWizardPagePlan::PAGE_ABOUT, WebsiteWizardPagePlan::PAGE_CONTACT],
    );

    expect($final['hero_image_url'])->toBe('https://cdn.test/hero-bg.png')
        ->and($final['sections'][2]['image_url'] ?? null)->toBe('https://cdn.test/contact.png')
        ->and(WebsiteStructuredLandingImages::resolveTypeImageUrl($final, 'about'))->toBe('');
});

test('retry clears only missing slot urls and preserves successful hero', function (): void {
    $plan = landingImagesStructurePlan();
    $assembled = WebsiteStructuredSiteAssembler::finalizeMultiPage(
        landingImagesPreFinalizeContent(),
        $plan,
        [WebsiteWizardPagePlan::PAGE_HOME, WebsiteWizardPagePlan::PAGE_ABOUT, WebsiteWizardPagePlan::PAGE_CONTACT],
    );

    $assembled['images_source'] = 'ai';

    foreach ($assembled['structured_sections'] as $pageKey => $sections) {
        foreach ($sections as $index => $section) {
            if (($section['type'] ?? '') !== 'about') {
                continue;
            }

            unset($section['image_url']);
            $assembled['structured_sections'][$pageKey][$index] = $section;
        }
    }

    foreach ($assembled['completed_section_slots'] as $slotKey => $section) {
        if (($section['type'] ?? '') !== 'about') {
            continue;
        }

        unset($section['image_url']);
        $assembled['completed_section_slots'][$slotKey] = $section;
    }

    unset($assembled['sections'][1]['image_url'], $assembled['pages']['about']['image_url']);

    $missing = WebsitePromptImagePipeline::missingLandingImageSlotLabels($assembled);
    expect($missing)->toContain('about');

    $cleared = WebsiteStructuredLandingImages::clearLandingUrlsForSlots($assembled, $missing);

    expect($cleared['hero_image_url'])->toBe('https://cdn.test/hero-bg.png')
        ->and(WebsiteStructuredLandingImages::resolveTypeImageUrl($cleared, 'contact'))->toBe('https://cdn.test/contact.png')
        ->and(WebsiteStructuredLandingImages::resolveTypeImageUrl($cleared, 'about'))->toBe('');
});

test('landing image completeness checks work for structure-driven multi-page content', function (): void {
    $plan = landingImagesStructurePlan();
    $assembled = WebsiteStructuredSiteAssembler::finalizeMultiPage(
        landingImagesPreFinalizeContent(),
        $plan,
        [WebsiteWizardPagePlan::PAGE_HOME, WebsiteWizardPagePlan::PAGE_ABOUT, WebsiteWizardPagePlan::PAGE_CONTACT],
    );

    $assembled['images_source'] = 'ai';

    expect(WebsitePromptImagePipeline::landingImageSlotsComplete($assembled))->toBeTrue()
        ->and(WebsitePromptImagePipeline::missingLandingImageSlotLabels($assembled))->toBe([]);
});

test('legacy flat website content without structured sections is unchanged by assembly helpers', function (): void {
    $legacy = [
        'sections' => [
            ['type' => 'hero', 'headline' => 'Hi'],
            ['type' => 'about', 'headline' => 'Story', 'image_url' => 'https://cdn.test/legacy-about.png'],
        ],
    ];

    $applied = WebsiteStructuredLandingImages::applyLandingUrls($legacy, [
        'about' => 'https://cdn.test/legacy-about.png',
    ]);

    expect(WebsiteStructuredLandingImages::isStructureDrivenContent($legacy))->toBeFalse()
        ->and($applied['sections'][1]['image_url'])->toBe('https://cdn.test/legacy-about.png')
        ->and($applied)->not->toHaveKey('structured_sections');
});