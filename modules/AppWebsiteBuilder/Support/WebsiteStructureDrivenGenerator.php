<?php

namespace Modules\AppWebsiteBuilder\Support;

use RuntimeException;
use Throwable;

/**
 * Structure-plan-driven content generation for the prompt wizard only.
 */
class WebsiteStructureDrivenGenerator
{
    public function __construct(
        protected WebsiteAiGenerator $aiGenerator,
    ) {}

    /**
     * @param  array<string, mixed>  $context
     * @param  array{pages?: list<array<string, mixed>>}  $structurePlan
     * @return array<string, mixed>
     */
    public function generate(string $siteType, array $context, array $structurePlan): array
    {
        return $this->regenerateSectionSlots($siteType, $context, $structurePlan, []);
    }

    /**
     * Resume or complete section generation for an existing payload (create or recovery).
     *
     * @param  array<string, mixed>  $context
     * @param  array{pages?: list<array<string, mixed>>}  $structurePlan
     * @param  array<string, mixed>  $existingContent
     * @return array<string, mixed>
     */
    public function regenerateSectionSlots(
        string $siteType,
        array $context,
        array $structurePlan,
        array $existingContent = [],
    ): array {
        $ownerPrompt = trim((string) ($context['user_prompt'] ?? $existingContent['user_prompt'] ?? ''));
        $wizardSiteName = WebsiteLandingHeaderCopy::shortSiteName(trim((string) ($context['wizard_site_name'] ?? $existingContent['site_name'] ?? '')));
        $existingStructured = is_array($existingContent['structured_sections'] ?? null)
            ? $existingContent['structured_sections']
            : (is_array($context['structured_sections'] ?? null) ? $context['structured_sections'] : []);
        $existingSlots = is_array($existingContent['completed_section_slots'] ?? null)
            ? $existingContent['completed_section_slots']
            : (is_array($context['completed_section_slots'] ?? null) ? $context['completed_section_slots'] : []);

        $resumeExisting = ($context['resume_existing'] ?? false) === true
            && is_array($existingContent['layout_config'] ?? null);

        $payload = $resumeExisting
            ? array_merge($existingContent, [
                'structured_sections' => $existingStructured,
                'completed_section_slots' => $existingSlots,
            ])
            : $this->buildShellPayload($siteType, $wizardSiteName, $ownerPrompt, $context, $existingStructured, $existingSlots, $structurePlan);

        $this->invokeCheckpoint($context, $payload);

        $structurePlan = is_array($payload['structure_plan'] ?? null) ? $payload['structure_plan'] : $structurePlan;
        $structurePlan = WebsiteSectionSlots::enrichStructurePlanSlots($structurePlan);
        $structurePlan = $this->initializePlanGenerationMeta($structurePlan);

        $designJson = json_encode([
            'brand_primary' => $payload['brand_primary'] ?? '',
            'theme' => $payload['theme'] ?? [],
            'layout' => $payload['layout_config'] ?? [],
            'tagline' => $payload['tagline'] ?? '',
        ], JSON_UNESCAPED_UNICODE) ?: '{}';

        $structured = is_array($payload['structured_sections'] ?? null) ? $payload['structured_sections'] : [];
        $completedSlots = is_array($payload['completed_section_slots'] ?? null) ? $payload['completed_section_slots'] : [];
        $errors = is_array($payload['section_generation_errors'] ?? null) ? $payload['section_generation_errors'] : [];

        /** @var list<string>|null $targetSlots */
        $targetSlots = is_array($context['target_slots'] ?? null) ? $context['target_slots'] : null;

        $phase4Generation = WebsiteDesignPhase4::contentHasPhase4($payload);

        foreach ($structurePlan['pages'] ?? [] as $pageIndex => $page) {
            if (! is_array($page)) {
                continue;
            }

            $pageSlug = (string) ($page['slug'] ?? '');
            $pageName = (string) ($page['name'] ?? WebsiteMultiPage::pageLabel($pageSlug));

            if ($pageSlug === '') {
                continue;
            }

            if (! isset($structured[$pageSlug]) || ! is_array($structured[$pageSlug])) {
                $structured[$pageSlug] = [];
            }

            foreach ($page['sections'] ?? [] as $sectionIndex => $planSection) {
                if (! is_array($planSection)) {
                    continue;
                }

                $sectionType = strtolower(trim((string) ($planSection['type'] ?? '')));
                $order = (int) ($planSection['order'] ?? ($sectionIndex + 1));
                $slot = WebsiteSectionSlots::slotForPlanSection($planSection, $pageSlug);

                if ($targetSlots !== null && ! in_array($slot, $targetSlots, true)) {
                    continue;
                }

                if (WebsiteSectionSlots::completedPayloadForSlot([
                    'structured_sections' => $structured,
                    'completed_section_slots' => $completedSlots,
                ], $slot) !== null) {
                    $structurePlan['pages'][$pageIndex]['sections'][$sectionIndex]['generation_status'] = WebsiteSectionSlots::STATUS_COMPLETED;
                    unset($structurePlan['pages'][$pageIndex]['sections'][$sectionIndex]['generation_error']);

                    continue;
                }

                $structurePlan['pages'][$pageIndex]['sections'][$sectionIndex]['generation_status'] = WebsiteSectionSlots::STATUS_PROCESSING;
                $structurePlan['pages'][$pageIndex]['sections'][$sectionIndex]['generation_started_at'] = now()->toIso8601String();

                try {
                    $sectionPayload = $this->generateOneSection(
                        $siteType,
                        $wizardSiteName !== '' ? $wizardSiteName : (string) ($payload['site_name'] ?? $siteType),
                        $ownerPrompt,
                        $pageSlug,
                        $pageName,
                        $sectionType,
                        $planSection,
                        $designJson,
                        '',
                        $phase4Generation,
                    );

                    $dupSlot = WebsiteSectionDuplicateGuard::findDuplicateSlotOnPage(
                        $structured,
                        $completedSlots,
                        $pageSlug,
                        $slot,
                        $sectionPayload,
                    );

                    if ($dupSlot !== null) {
                        $sectionPayload = $this->generateOneSection(
                            $siteType,
                            $wizardSiteName !== '' ? $wizardSiteName : (string) ($payload['site_name'] ?? $siteType),
                            $ownerPrompt,
                            $pageSlug,
                            $pageName,
                            $sectionType,
                            $planSection,
                            $designJson,
                            'IMPORTANT: The previous draft duplicated another section on this page ('.$dupSlot.'). '
                            .'Write clearly different headlines and body copy. Do not repeat sentences from other sections.',
                            $phase4Generation,
                        );

                        $dupSlot = WebsiteSectionDuplicateGuard::findDuplicateSlotOnPage(
                            $structured,
                            $completedSlots,
                            $pageSlug,
                            $slot,
                            $sectionPayload,
                        );

                        if ($dupSlot !== null) {
                            throw new RuntimeException(__('Section content duplicated another block on this page. Retry this section.'));
                        }
                    }

                    $sectionPayload['structure_slot'] = $slot;
                    $sectionPayload['generation_status'] = WebsiteSectionSlots::STATUS_COMPLETED;
                    $structured[$pageSlug] = WebsiteSectionSlots::upsertSectionBySlot($structured[$pageSlug], $sectionPayload);
                    $completedSlots[$slot] = $sectionPayload;
                    $structurePlan['pages'][$pageIndex]['sections'][$sectionIndex]['generation_status'] = WebsiteSectionSlots::STATUS_COMPLETED;
                    unset($structurePlan['pages'][$pageIndex]['sections'][$sectionIndex]['generation_error'], $errors[$slot]);
                } catch (Throwable $exception) {
                    $safe = WebsiteSectionSlots::sanitizeError($exception->getMessage());
                    $structurePlan['pages'][$pageIndex]['sections'][$sectionIndex]['generation_status'] = WebsiteSectionSlots::STATUS_FAILED;
                    $structurePlan['pages'][$pageIndex]['sections'][$sectionIndex]['generation_error'] = $safe;
                    $errors[$slot] = $safe;
                }

                $payload['structured_sections'] = $structured;
                $payload['completed_section_slots'] = $completedSlots;
                $payload['structure_plan'] = $structurePlan;
                $payload['sections'] = $structured[WebsiteWizardPagePlan::PAGE_HOME] ?? [];

                $this->invokeCheckpoint($context, $payload);
            }
        }

        $payload['structured_sections'] = $structured;
        $payload['completed_section_slots'] = $completedSlots;
        $payload['structure_plan'] = $structurePlan;

        $hero = WebsiteStructuredSections::sectionByType($payload, WebsiteWizardPagePlan::PAGE_HOME, 'hero');

        if ($hero !== []) {
            if (trim((string) ($payload['hero_image_query'] ?? '')) === '' && filled($hero['image_query'] ?? null)) {
                $payload['hero_image_query'] = (string) $hero['image_query'];
            }
            if (trim((string) ($payload['hero_image_alt'] ?? '')) === '' && filled($hero['image_alt'] ?? null)) {
                $payload['hero_image_alt'] = (string) $hero['image_alt'];
            }
        }

        $payload['sections'] = $structured[WebsiteWizardPagePlan::PAGE_HOME] ?? [];

        $payload = WebsiteSectionSlots::syncSiteGenerationStatus(
            $errors !== [] ? array_merge($payload, ['section_generation_errors' => $errors]) : $payload,
        );

        if (($context['resume_existing'] ?? false) !== true) {
            $enriched = WebsiteLandingAssets::enrich($payload, $siteType, $ownerPrompt);
            $enriched = WebsiteDesignQualityGate::applyContentQuality($enriched);
            $enriched['structure_driven'] = true;
            $enriched['ai_image_budget_policy'] = 'structure_dynamic';

            if (function_exists('log_ai_usage')) {
                $provider = 'openai';
                $model = 'gpt-4o-mini';
                log_ai_usage(array_merge([
                    'provider' => $provider,
                    'capability' => 'content',
                    'model' => $model,
                    'feature' => 'website-builder.generate',
                    'status' => ($enriched['section_generation_status'] ?? '') === 'completed' ? 'success' : 'partial',
                    'metadata' => [
                        'site_type' => $siteType,
                        'structure_driven' => true,
                        'section_slots' => count($completedSlots),
                    ],
                ], $this->aiGenerator->pullAccumulatedChatUsage()));
            }

            return $enriched;
        }

        $payload['structure_driven'] = true;

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $context
     * @param  array{pages?: list<array<string, mixed>>}  $structurePlan
     * @param  array<string, list<array<string, mixed>>>  $existingStructured
     * @param  array<string, mixed>  $existingSlots
     * @return array<string, mixed>
     */
    protected function buildShellPayload(
        string $siteType,
        string $wizardSiteName,
        string $ownerPrompt,
        array $context,
        array $existingStructured,
        array $existingSlots,
        array $structurePlan,
    ): array {
        $shell = $this->generateGlobalShell($siteType, $wizardSiteName, $ownerPrompt);

        $varietySeed = bin2hex(random_bytes(8));
        $brandColors = WebsiteBrandPalette::resolve(
            $ownerPrompt,
            $siteType,
            $wizardSiteName,
            (string) ($shell['brand_primary'] ?? ''),
            (string) data_get($shell, 'theme.brand_secondary', ''),
            $varietySeed,
        );

        $payload = [
            'site_name' => $wizardSiteName !== '' ? $wizardSiteName : (string) ($shell['site_name'] ?? $siteType),
            'tagline' => (string) ($shell['tagline'] ?? ''),
            'nav_cta_text' => WebsiteLandingHeaderCopy::shortNavCta(trim((string) ($shell['nav_cta_text'] ?? ''))),
            'brand_primary' => $brandColors['primary'],
            'brand_palette_category' => $brandColors['category'],
            'hero_image_query' => (string) ($shell['hero_image_query'] ?? ''),
            'hero_image_alt' => (string) ($shell['hero_image_alt'] ?? ''),
            'site_logo_query' => trim((string) ($shell['site_logo_query'] ?? '')),
            'footer_tagline' => trim((string) ($shell['footer_tagline'] ?? '')),
            'source' => 'ai',
            'generation_mode' => 'prompt',
            'user_prompt' => $ownerPrompt,
            'structure_plan' => WebsiteSectionSlots::enrichStructurePlanSlots($structurePlan),
            'structured_sections' => $existingStructured,
            'completed_section_slots' => $existingSlots,
            'section_generation_status' => 'partial',
        ];

        $layoutInput = is_array($shell['layout'] ?? null) ? $shell['layout'] : [];
        $themeInput = is_array($shell['theme'] ?? null) ? $shell['theme'] : [];
        $themeInput['brand_secondary'] = $brandColors['secondary'];

        $phase3Generation = WebsiteDesignPhase3::willApplyOnNewGeneration();

        if (config('website_builder.design_v2', true)) {
            $payload['design_version'] = 2;
        }

        $payload = WebsiteDesignPhase3::applyGenerationMarker($payload);
        $payload = WebsiteDesignPhase4::applyGenerationMarker($payload);
        $payload = WebsiteDesignPhase5::applyGenerationMarker($payload);

        if (WebsiteDesignPhase4::contentHasPhase4($payload)) {
            $fromAi = is_string($shell['content_language'] ?? null) ? $shell['content_language'] : null;

            if (WebsiteDesignPhase5::contentHasPhase5($payload)) {
                $payload['content_language'] = WebsiteContentLanguage::resolveForPhase5($fromAi);
            } else {
                $payload['content_language'] = WebsiteContentLanguage::resolve($fromAi);
            }
        }

        $payload['layout_variety_seed'] = $varietySeed;
        $payload['layout_config'] = WebsiteAiLayout::resolve(
            $layoutInput,
            $siteType,
            $ownerPrompt,
            $varietySeed,
            $phase3Generation,
        );
        $payload['theme'] = WebsiteAiTheme::resolve(
            $themeInput,
            $ownerPrompt,
            (string) $payload['brand_primary'],
            '',
            $varietySeed,
        );

        $skin = WebsiteAiLayout::readStoredSkin($payload['layout_config'])
            ?? (string) data_get($payload['layout_config'], 'skin', 'modern');
        $payload['theme'] = WebsiteFontPairs::applyToTheme($payload['theme'], $skin);

        $payload = WebsiteAiStyleCompatibility::apply($payload, $varietySeed);

        $payload = WebsiteThemeTokens::freezeOnContent($payload);
        $payload = WebsiteDesignQualityGate::applyTokenContrast($payload);

        $deferAiImages = ($context['defer_ai_images'] ?? false) === true;
        if (WebsitePromptImagePipeline::isAdminAiImagesEnabled()) {
            $payload['use_ai_images'] = true;
            $payload['landing_images_mode'] = 'ai';
            if ($deferAiImages) {
                $payload['ai_images_deferred'] = true;
                $payload['ai_images_status'] = 'processing';
            }
        } else {
            $payload['landing_images_mode'] = 'none';
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $context
     */
    protected function invokeCheckpoint(array $context, array $payload): void
    {
        $checkpoint = $context['checkpoint'] ?? null;

        if (! is_callable($checkpoint)) {
            return;
        }

        $checkpoint($payload);
    }

    /**
     * @param  array{pages?: list<array<string, mixed>>}  $structurePlan
     * @return array{pages: list<array<string, mixed>>}
     */
    protected function initializePlanGenerationMeta(array $structurePlan): array
    {
        $structurePlan = WebsiteSectionSlots::enrichStructurePlanSlots($structurePlan);

        foreach ($structurePlan['pages'] ?? [] as $pi => $page) {
            if (! is_array($page)) {
                continue;
            }

            $slug = (string) ($page['slug'] ?? '');

            foreach ($page['sections'] ?? [] as $si => $section) {
                if (! is_array($section)) {
                    continue;
                }

                if (! isset($section['generation_status'])) {
                    $structurePlan['pages'][$pi]['sections'][$si]['generation_status'] = WebsiteSectionSlots::STATUS_PENDING;
                }
            }
        }

        return $structurePlan;
    }

    protected function generateGlobalShell(string $siteType, string $siteName, string $ownerPrompt): array
    {
        $detectedIndustry = WebsitePromptIndustry::detect($ownerPrompt, $siteType);

        $prompt = implode("\n", array_filter([
            'Plan the GLOBAL design system and site chrome for a multi-page business website.',
            'Do NOT write full page section copy — only global fields.',
            $siteName !== '' ? 'Site name: '.$siteName : null,
            'Industry hint: '.$siteType,
            $detectedIndustry !== null ? 'Detected vertical (use coherent layout+theme): '.WebsitePromptIndustry::label($detectedIndustry) : null,
            'Owner brief:',
            $ownerPrompt,
            '',
            WebsiteDesignPhase4::willApplyOnNewGeneration()
                ? 'Return JSON: site_name, tagline, nav_cta_text, brand_primary, hero_image_query, hero_image_alt, site_logo_query, footer_tagline, content_language, layout (complete per rules), theme (complete per rules).'
                : 'Return JSON: site_name, tagline, nav_cta_text, brand_primary, hero_image_query, hero_image_alt, site_logo_query, footer_tagline, layout (complete per rules), theme (complete per rules).',
            WebsiteBrandPalette::promptInstructions(),
            WebsiteAiLayout::promptInstructions(),
            config('website_builder.design_v2', true)
                ? WebsiteDesignV2Prompt::shellStyleAddendum()
                : null,
            WebsiteDesignPhase3::willApplyOnNewGeneration()
                ? WebsiteDesignV2Prompt::phase3LayoutAddendum()
                : null,
            WebsiteDesignPhase5::willApplyOnNewGeneration()
                ? WebsiteDesignV5Prompt::shellAddendum()
                : (WebsiteDesignPhase4::willApplyOnNewGeneration()
                    ? WebsiteDesignV4Prompt::shellAddendum()
                    : null),
        ]));

        $decoded = $this->aiGenerator->requestOpenAiJson(
            'You are a brand designer for websites. Return valid JSON only.',
            $prompt,
            0.45,
        );

        $layoutInput = is_array($decoded['layout'] ?? null) ? $decoded['layout'] : [];

        if (! WebsiteAiLayout::isComplete($layoutInput)) {
            $missing = WebsiteAiLayout::missingLayoutKeys($layoutInput);
            $retryPrompt = $missing !== []
                ? $prompt."\n\nReturn complete layout and theme objects. Missing or invalid: ".implode(', ', $missing).'.'
                : $prompt."\n\nReturn complete layout and theme objects.";

            $decoded = $this->aiGenerator->requestOpenAiJson(
                'You are a brand designer for websites. Return valid JSON only.',
                $retryPrompt,
                0.35,
            );
        }

        return $decoded;
    }

    /**
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    protected function generateOneSection(
        string $siteType,
        string $siteName,
        string $ownerPrompt,
        string $pageSlug,
        string $pageName,
        string $sectionType,
        array $meta,
        string $designJson,
        string $additionalInstructions = '',
        bool $phase4Generation = false,
    ): array {
        $renderType = $sectionType;
        if ($sectionType === 'details') {
            $renderType = 'details';
        }

        $userPrompt = WebsiteSectionContentSchemas::userPromptForSection(
            $siteName,
            $ownerPrompt,
            $pageSlug,
            $pageName,
            $sectionType,
            $meta,
            $designJson,
            $phase4Generation,
        );

        if (trim($additionalInstructions) !== '') {
            $userPrompt .= "\n\n".trim($additionalInstructions);
        }

        $decoded = $this->aiGenerator->requestOpenAiJson(
            'You write one landing page section. Return valid JSON only for that section.',
            $userPrompt,
            0.65,
        );

        return WebsiteSectionContentSchemas::normalizeSectionPayload($renderType, $decoded, $meta);
    }
}