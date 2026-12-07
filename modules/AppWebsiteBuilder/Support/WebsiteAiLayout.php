<?php

namespace Modules\AppWebsiteBuilder\Support;

class WebsiteAiLayout
{
    /**
     * Body sections after hero, before footer (fixed display order).
     *
     * @return list<string>
     */
    public static function canonicalBodySectionOrder(): array
    {
        return ['about', 'services', 'highlights', 'faq', 'contact'];
    }

    /**
     * Baseline keys used for AI completeness and non–phase-3 sites.
     *
     * @return array<string, list<string>>
     */
    public static function baselineAllowedVariants(): array
    {
        return [
            'nav' => ['light', 'dark', 'minimal', 'centered-logo', 'editorial-asymmetric', 'cta-forward', 'overlay-hero'],
            'hero' => ['split', 'center', 'banner', 'overlap', 'fullscreen-overlay', 'split-asymmetric'],
            'about' => ['split', 'split-reverse', 'stack', 'asymmetric-editorial', 'full-bleed-image'],
            'services' => ['image-cards', 'feature-list', 'icon-row', 'product-grid', 'menu-rows', 'zigzag-rows', 'editorial-rows'],
            'highlights' => ['icon-cards', 'stat-row', 'list-check', 'mosaic', 'quote-wall'],
            'faq' => ['accordion', 'simple', 'side-by-side', 'sticky-toc'],
            'contact' => ['gradient', 'light-split', 'minimal-bar', 'split-immersive', 'editorial-contact'],
        ];
    }

    /**
     * Extra layout values introduced in design phase 3.
     *
     * @return array<string, list<string>>
     */
    public static function phase3ExtraVariants(): array
    {
        return [
            'services' => ['numbered-steps', 'bento'],
            'highlights' => ['big-numbers'],
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    public static function baselineAllowedPageVariants(): array
    {
        return [
            'page_intro' => ['standard', 'centered', 'split', 'banner'],
            'values' => ['icon-grid', 'split-cards', 'list'],
            'services_cta' => ['banner', 'split', 'centered'],
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    public static function phase3ExtraPageVariants(): array
    {
        return [
            'team' => ['grid', 'grid-with-hover', 'large-cards'],
            'process' => ['steps', 'timeline'],
            'services_cta' => ['split-image'],
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    public static function allowedVariants(bool $includePhase3 = false): array
    {
        $merged = self::baselineAllowedVariants();

        if (! $includePhase3) {
            return $merged;
        }

        foreach (self::phase3ExtraVariants() as $key => $extra) {
            $merged[$key] = array_values(array_unique(array_merge($merged[$key] ?? [], $extra)));
        }

        return $merged;
    }

    /**
     * @return array<string, list<string>>
     */
    public static function allowedPageVariants(bool $includePhase3 = false): array
    {
        $merged = self::baselineAllowedPageVariants();

        if (! $includePhase3) {
            return $merged;
        }

        foreach (self::phase3ExtraPageVariants() as $key => $extra) {
            if ($key === 'services_cta') {
                $merged[$key] = array_values(array_unique(array_merge($merged[$key] ?? [], $extra)));
            } else {
                $merged[$key] = $extra;
            }
        }

        return $merged;
    }

    /**
     * @return array<string, string>
     */
    public static function phase3LayoutFallbacks(): array
    {
        return [
            'services.numbered-steps' => 'feature-list',
            'services.bento' => 'image-cards',
            'highlights.big-numbers' => 'stat-row',
            'team.grid-with-hover' => 'grid',
            'team.large-cards' => 'grid',
            'process.timeline' => 'steps',
            'services_cta.split-image' => 'split',
        ];
    }

    /**
     * @param  array<string, mixed>  $layout
     * @return array<string, mixed>
     */
    public static function stripPhase3ExclusiveLayoutValues(array $layout): array
    {
        $fallbacks = self::phase3LayoutFallbacks();

        foreach (['services', 'highlights'] as $globalKey) {
            $value = strtolower(trim((string) ($layout[$globalKey] ?? '')));
            $mapKey = $globalKey.'.'.$value;
            if ($value !== '' && isset($fallbacks[$mapKey])) {
                $layout[$globalKey] = $fallbacks[$mapKey];
            }
        }

        foreach (['team', 'process', 'services_cta'] as $pageKey) {
            $value = strtolower(trim((string) ($layout[$pageKey] ?? '')));
            $mapKey = $pageKey.'.'.$value;
            if ($value !== '' && isset($fallbacks[$mapKey])) {
                $layout[$pageKey] = $fallbacks[$mapKey];
            }
        }

        return $layout;
    }

    /**
     * Optional prompt-only layout keys (validated, defaulted — not required for layout completeness).
     *
     * @return array<string, list<string>>
     */
    public static function allowedOptionalLayoutKeys(): array
    {
        return [
            'section_background' => WebsiteSectionBackground::allowedModes(),
            'generic_section' => ['stack', 'media-left', 'media-right', 'full-bleed'],
        ];
    }

    /**
     * @return list<string>
     */
    public static function missingLayoutKeys(array $layoutFromAi, bool $includePhase3 = false): array
    {
        $missing = [];
        $variantAllowed = self::allowedVariants($includePhase3);

        foreach (array_keys($variantAllowed) as $key) {
            $value = strtolower(trim((string) ($layoutFromAi[$key] ?? '')));
            if ($value === '' || ! in_array($value, $variantAllowed[$key], true)) {
                $missing[] = 'layout.'.$key;
            }
        }

        if (! is_array($layoutFromAi['sections'] ?? null) || self::sanitizeSectionOrder($layoutFromAi['sections']) === null) {
            $missing[] = 'layout.sections';
        }

        $skin = strtolower(trim((string) ($layoutFromAi['skin'] ?? '')));
        if ($skin === '' || ! in_array($skin, self::allowedSkins(), true)) {
            $missing[] = 'layout.skin';
        }

        return $missing;
    }

    /**
     * @param  array<string, mixed>  $layoutConfig
     * @return array<string, mixed>
     */
    public static function normalizeStoredLayout(array $layoutConfig): array
    {
        if (is_array($layoutConfig['global'] ?? null) && $layoutConfig['global'] !== []) {
            $layoutConfig['pages'] = is_array($layoutConfig['pages'] ?? null) ? $layoutConfig['pages'] : [];

            return self::mirrorGlobalLayoutKeys($layoutConfig);
        }

        $global = [];
        foreach (self::allowedVariants(true) as $key => $allowed) {
            $value = strtolower(trim((string) ($layoutConfig[$key] ?? '')));
            if ($value !== '' && in_array($value, $allowed, true)) {
                $global[$key] = $value;
            }
        }

        foreach (self::extractOptionalLayoutFromConfig($layoutConfig) as $optKey => $optValue) {
            $global[$optKey] = $optValue;
        }

        if ($global === [] && ! is_array($layoutConfig['section_backgrounds'] ?? null)) {
            return $layoutConfig;
        }

        $layoutConfig['global'] = $global;
        $layoutConfig['pages'] = is_array($layoutConfig['pages'] ?? null) ? $layoutConfig['pages'] : [];

        return self::mirrorGlobalLayoutKeys($layoutConfig);
    }

    /**
     * @param  array<string, mixed>  $layoutConfig
     * @return array<string, mixed>
     */
    public static function resolveForPage(
        array $layoutConfig,
        string $pageSlug,
        bool $isPromptSite,
        bool $includePhase3 = false,
    ): array {
        if (! $isPromptSite || $layoutConfig === []) {
            return $layoutConfig;
        }

        $normalized = self::normalizeStoredLayout($layoutConfig);
        $global = is_array($normalized['global'] ?? null) ? $normalized['global'] : [];
        $pageKey = strtolower(trim($pageSlug));

        if ($pageKey === '' || $pageKey === 'index') {
            $pageKey = WebsiteWizardPagePlan::PAGE_HOME;
        }

        $pages = is_array($normalized['pages'] ?? null) ? $normalized['pages'] : [];
        $overrides = is_array($pages[$pageKey] ?? null) ? $pages[$pageKey] : [];
        $merged = array_merge($global, self::sanitizePageOverrides($overrides, $includePhase3));

        foreach (['skin', 'template_key', 'source', 'layout_source', 'layout_variety_seed', 'sections', 'from_template'] as $metaKey) {
            if (array_key_exists($metaKey, $normalized)) {
                $merged[$metaKey] = $normalized[$metaKey];
            }
        }

        if (is_array($normalized['section_backgrounds'] ?? null)) {
            $merged['section_backgrounds'] = WebsiteSectionBackground::sanitizePerSectionMap($normalized['section_backgrounds']);
        }

        if (! $includePhase3) {
            $merged = self::stripPhase3ExclusiveLayoutValues($merged);
        }

        return $merged;
    }

    /**
     * @param  array<string, mixed>  $layoutFromAi
     */
    public static function isComplete(array $layoutFromAi, bool $includePhase3 = false): bool
    {
        return self::missingLayoutKeys($layoutFromAi, $includePhase3) === [];
    }

    /**
     * @param  array<string, mixed>  $layoutFromAi
     * @return array<string, mixed>
     */
    public static function resolve(
        array $layoutFromAi,
        string $siteType,
        string $userPrompt,
        string $varietySeed = '',
        bool $includePhase3 = false,
        bool $aiFirstDiversity = false,
    ): array {
        $userPrompt = trim($userPrompt);
        $promptMode = $userPrompt !== '';
        $varietySeed = trim($varietySeed);
        if ($varietySeed === '') {
            $varietySeed = bin2hex(random_bytes(8));
        }

        $seed = $promptMode ? $userPrompt : trim($siteType);
        $varietyBlob = $seed.'|'.$varietySeed;
        $industry = WebsitePromptIndustry::detect($seed, $siteType);
        $hints = self::inferVariantsFromPrompt($seed, $siteType, $varietyBlob);
        $userExplicit = self::inferExplicitUserLayoutChoices($userPrompt);

        $aiComplete = self::isComplete($layoutFromAi, $includePhase3);

        $variantAllowed = self::allowedVariants($includePhase3);

        $global = [];
        foreach ($variantAllowed as $key => $allowed) {
            $fromUser = strtolower(trim((string) ($userExplicit[$key] ?? '')));
            if ($fromUser !== '' && in_array($fromUser, $allowed, true)) {
                $global[$key] = $fromUser;

                continue;
            }

            $fromAi = strtolower(trim((string) ($layoutFromAi[$key] ?? '')));
            if ($fromAi !== '' && in_array($fromAi, $allowed, true)) {
                $global[$key] = $fromAi;

                continue;
            }

            if (! $aiFirstDiversity
                && isset($hints[$key])
                && in_array($hints[$key], $allowed, true)) {
                $global[$key] = $hints[$key];

                continue;
            }

            if ($promptMode) {
                $global[$key] = $allowed[self::hashIndex($varietyBlob.'|'.$key, count($allowed))];
            } else {
                $global[$key] = $allowed[self::hashIndex($varietyBlob.'|'.$siteType.'|'.$key, count($allowed))];
            }
        }

        foreach (self::allowedOptionalLayoutKeys() as $optKey => $optAllowed) {
            $fromUser = strtolower(trim((string) ($userExplicit[$optKey] ?? '')));
            if ($fromUser !== '' && in_array($fromUser, $optAllowed, true)) {
                $global[$optKey] = $fromUser;

                continue;
            }

            $fromAi = strtolower(trim((string) ($layoutFromAi[$optKey] ?? '')));
            if ($fromAi !== '' && in_array($fromAi, $optAllowed, true)) {
                $global[$optKey] = $fromAi;

                continue;
            }

            if ($optKey === 'section_background') {
                $industryMode = WebsiteSectionBackground::recommendedModeForIndustry($industry, $varietyBlob);
                if ($industryMode !== null) {
                    $global[$optKey] = $industryMode;

                    continue;
                }
            }

            if ($promptMode) {
                $global[$optKey] = $optAllowed[self::hashIndex($varietyBlob.'|'.$optKey, count($optAllowed))];
            }
        }

        if (is_array($layoutFromAi['section_backgrounds'] ?? null)) {
            $global['section_backgrounds'] = WebsiteSectionBackground::sanitizePerSectionMap($layoutFromAi['section_backgrounds']);
        }

        $skinFromUser = strtolower(trim((string) ($userExplicit['skin'] ?? '')));
        $allowedSkins = self::allowedSkins();
        $skinFromAi = strtolower(trim((string) ($layoutFromAi['skin'] ?? '')));
        if ($skinFromUser !== '' && in_array($skinFromUser, $allowedSkins, true)) {
            $skin = $skinFromUser;
        } elseif ($skinFromAi !== '' && in_array($skinFromAi, $allowedSkins, true)) {
            $skin = $skinFromAi;
        } else {
            $skin = self::inferSkin($varietyBlob.($promptMode ? '' : '|'.$siteType), $siteType);
        }

        if ($promptMode
            && ! WebsitePromptImagePipeline::isAdminAiImagesEnabled()
            && in_array((string) ($global['services'] ?? ''), ['image-cards', 'product-grid'], true)) {
            $global['services'] = 'icon-row';
        }

        $pages = self::resolvePageLayoutsFromAi(
            is_array($layoutFromAi['pages'] ?? null) ? $layoutFromAi['pages'] : [],
            $global,
            $varietyBlob,
            $hints,
            $promptMode,
            $includePhase3,
            $aiFirstDiversity,
            $aiComplete,
        );

        $layoutSource = 'inferred';
        if ($aiComplete) {
            $layoutSource = 'ai';
        } elseif (! $aiFirstDiversity && $promptMode && $hints !== []) {
            $layoutSource = 'prompt_inferred';
        }

        $config = [
            'template_key' => 'ai-prompt',
            'source' => 'ai',
            'from_template' => false,
            'sections' => self::canonicalBodySectionOrder(),
            'layout_source' => $layoutSource,
            'layout_variety_seed' => $varietySeed,
            'prompt_industry' => $industry,
            'skin' => $skin,
            'global' => $global,
            'pages' => $pages,
        ];

        return self::mirrorGlobalLayoutKeys($config);
    }

    /**
     * @param  array<string, mixed>  $layout
     * @param  array<string, mixed>  $patch
     * @return array<string, mixed>
     */
    public static function patchLayout(array $layout, array $patch): array
    {
        $layout = is_array($layout) ? $layout : [];
        $layout = self::normalizeStoredLayout($layout);
        $global = is_array($layout['global'] ?? null) ? $layout['global'] : [];

        foreach (self::allowedVariants() as $key => $allowed) {
            if (! array_key_exists($key, $patch)) {
                continue;
            }

            $value = strtolower(trim((string) $patch[$key]));

            if ($value !== '' && in_array($value, $allowed, true)) {
                $global[$key] = $value;
            }
        }

        if (array_key_exists('skin', $patch)) {
            $skin = preg_replace('/[^a-z0-9-]/', '', strtolower(trim((string) $patch['skin'])));

            if ($skin !== '' && in_array($skin, self::allowedSkins(), true)) {
                $layout['skin'] = $skin;
            }
        }

        foreach (self::allowedOptionalLayoutKeys() as $key => $allowed) {
            if (! array_key_exists($key, $patch)) {
                continue;
            }

            $sanitized = self::sanitizeOptionalLayoutValue($key, $patch[$key]);

            if ($sanitized !== null) {
                $global[$key] = $sanitized;
            }
        }

        if (array_key_exists('section_backgrounds', $patch) && is_array($patch['section_backgrounds'])) {
            $layout['section_backgrounds'] = WebsiteSectionBackground::sanitizePerSectionMap($patch['section_backgrounds']);
        }

        $layout['global'] = $global;

        return self::mirrorGlobalLayoutKeys($layout);
    }

    /**
     * @return array<string, string>
     */
    public static function inferPatchFromEditInstruction(string $instruction): array
    {
        $instruction = trim($instruction);

        if ($instruction === '') {
            return [];
        }

        $blob = strtolower($instruction);
        $hints = self::inferVariantsFromPrompt($instruction, '');
        $patch = [];

        foreach (self::allowedVariants() as $key => $allowed) {
            if (! isset($hints[$key])) {
                continue;
            }

            $mentionsKey = match ($key) {
                'nav' => (bool) preg_match('/\b(nav|navigation|menu bar|header bar)\b/', $blob),
                'hero' => (bool) preg_match('/\b(hero|banner|above the fold|header section)\b/', $blob),
                'about' => (bool) preg_match('/\b(about)\b/', $blob),
                'services' => (bool) preg_match('/\b(service|services|offering|icon row|photo card|product grid)\b/', $blob),
                'highlights' => (bool) preg_match('/\b(highlight|benefit|feature row)\b/', $blob),
                'faq' => (bool) preg_match('/\b(faq|questions?)\b/', $blob),
                'contact' => (bool) preg_match('/\b(contact|footer form)\b/', $blob),
                default => false,
            };

            if ($mentionsKey && in_array($hints[$key], $allowed, true)) {
                $patch[$key] = $hints[$key];
            }
        }

        foreach (self::allowedVariants() as $key => $allowed) {
            foreach ($allowed as $variant) {
                if (str_contains($blob, str_replace('-', ' ', $variant)) || str_contains($blob, $variant)) {
                    $patch[$key] = $variant;
                }
            }
        }

        if (preg_match('/\b(layout|ui|design|look|style|skin|color pattern|color scheme|whole website)\b/', $blob)) {
            $skin = self::inferSkin($instruction, '');

            if ($skin !== '') {
                $patch['skin'] = $skin;
            }
        }

        return $patch;
    }

    /**
     * @return list<string>
     */
    public static function allowedSkins(): array
    {
        return ['corporate', 'marketplace', 'saas', 'glass', 'luxury', 'studio', 'pulse', 'modern'];
    }

    /**
     * Persisted skin on stored layout_config (top-level meta or global.skin).
     */
    public static function readStoredSkin(array $layoutConfig): ?string
    {
        if ($layoutConfig === []) {
            return null;
        }

        $normalized = self::normalizeStoredLayout($layoutConfig);

        foreach ([
            (string) ($normalized['skin'] ?? ''),
            (string) data_get($normalized, 'global.skin', ''),
        ] as $raw) {
            $skin = preg_replace('/[^a-z0-9-]/', '', strtolower(trim($raw)));

            if ($skin !== '' && in_array($skin, self::allowedSkins(), true)) {
                return $skin;
            }
        }

        return null;
    }

    /**
     * Idempotent: infer and set layout_config.skin only when no valid stored skin exists.
     *
     * @param  array<string, mixed>  $layoutConfig
     * @return array<string, mixed>
     */
    public static function backfillMissingSkinInLayoutConfig(
        array $layoutConfig,
        string $userPrompt,
        string $siteType,
    ): array {
        if (self::readStoredSkin($layoutConfig) !== null) {
            return $layoutConfig;
        }

        $layoutConfig['skin'] = self::inferSkin($userPrompt, $siteType);

        return self::normalizeStoredLayout($layoutConfig);
    }

    /**
     * Explicit layout keys mentioned in the owner prompt (highest PHP priority after stored patches).
     *
     * @return array<string, string>
     */
    public static function inferExplicitUserLayoutChoices(string $userPrompt): array
    {
        $userPrompt = trim($userPrompt);

        if ($userPrompt === '') {
            return [];
        }

        $blob = strtolower($userPrompt);
        $choices = [];

        foreach (self::allowedVariants() as $key => $allowed) {
            foreach ($allowed as $variant) {
                $spaced = str_replace('-', ' ', $variant);
                if (str_contains($blob, $variant) || str_contains($blob, $spaced)) {
                    $choices[$key] = $variant;
                }
            }
        }

        foreach (self::allowedOptionalLayoutKeys() as $key => $allowed) {
            foreach ($allowed as $variant) {
                $spaced = str_replace('-', ' ', $variant);
                if (str_contains($blob, $variant) || str_contains($blob, $spaced)) {
                    $choices[$key] = $variant;
                }
            }
        }

        foreach (self::allowedSkins() as $skin) {
            if (preg_match('/\bskin[:\s]+'.$skin.'\b/', $blob) || preg_match('/\b'.$skin.' skin\b/', $blob)) {
                $choices['skin'] = $skin;
            }
        }

        if (preg_match('/\bsection background[:\s]+(default|alternate|brand|muted|dark)\b/', $blob, $match)) {
            $choices['section_background'] = $match[1];
        }

        return $choices;
    }

    public static function inferSkin(string $userPrompt, string $siteType): string
    {
        $blob = strtolower(trim($userPrompt.' '.$siteType));
        $industry = WebsitePromptIndustry::detect($userPrompt, $siteType);
        $industrySkin = WebsitePromptIndustry::skinHint($industry ?? '', $blob);
        if ($industrySkin !== null) {
            return $industrySkin;
        }

        if (preg_match('/\b(restaurant|cafe|food|delivery|dining|bistro|bakery|catering|pizza)\b/', $blob)) {
            return 'marketplace';
        }

        if (preg_match('/\b(saas|software|app|platform|tech|startup|ai)\b/', $blob)) {
            return 'saas';
        }

        if (preg_match('/\b(agency|creative|studio|portfolio|photography|design)\b/', $blob)) {
            return 'studio';
        }

        if (preg_match('/\b(luxury|boutique|fashion|elegant|wedding|bridal)\b/', $blob)) {
            return 'luxury';
        }

        if (preg_match('/\b(?:salon|spa\b|beauty|wellness|massage|yoga)\b/', $blob)
            && ! preg_match('/\b(?:medical|clinic|hospital|dental|doctor|physician)\b/', $blob)) {
            return 'luxury';
        }

        if (preg_match('/\b(deals|flash|bold|ads|gym|fitness|nightlife|bar)\b/', $blob)) {
            return 'pulse';
        }

        if (preg_match('/\b(?:law firm|attorney|accountant|cpa\b|consulting firm)\b/', $blob)) {
            return 'corporate';
        }

        if (preg_match('/\b(cleaning|plumber|electrician|contractor|business|corporate|b2b)\b/', $blob)) {
            return 'corporate';
        }

        if (preg_match('/\b(?:medical|clinic|hospital|dental|healthcare)\b/', $blob)) {
            return 'glass';
        }

        if (preg_match('/\b(?:school|university|college|academy)\b/', $blob)) {
            return 'corporate';
        }

        if (preg_match('/\b(minimal|modern|glass)\b/', $blob)) {
            return 'glass';
        }

        $skins = ['corporate', 'marketplace', 'saas', 'glass', 'luxury', 'studio', 'pulse'];

        return $skins[self::hashIndex($blob.'|skin', count($skins))];
    }

    public static function promptInstructions(): string
    {
        $variants = collect(self::allowedVariants())
            ->map(fn (array $options, string $key) => $key.': '.implode('|', $options))
            ->implode('; ');

        $pageVariants = collect(self::allowedPageVariants())
            ->map(fn (array $options, string $key) => $key.': '.implode('|', $options))
            ->implode('; ');

        $optional = collect(self::allowedOptionalLayoutKeys())
            ->map(fn (array $options, string $key) => $key.': '.implode('|', $options))
            ->implode('; ');

        return implode("\n", [
            'This is prompt-only generation — do NOT copy any pre-made website template, template gallery id, or fixed layout preset.',
            'Required "layout" object with ALL keys set from the owner instructions: '.$variants.'; layout.skin: '.implode('|', self::allowedSkins()).'.',
            'layout.sections: MUST be exactly this order — about, services, highlights, faq, contact (each once).',
            'Optional layout.pages object with slugs home, about, services, contact — override global section keys or set page keys: '.$pageVariants.'.',
            'Optional layout keys (use when they improve variety): '.$optional.'. Optional layout.section_backgrounds object maps section slugs (about, services, highlights, faq, contact) to default|brand|muted|dark.',
            'Pick layout.section_background alternate or muted for gentle banding; brand for soft brand washes; dark only for upscale prompts — keep text readable.',
            'Pick layout.generic_section for structure-driven custom sections: stack, media-left, media-right, full-bleed.',
            'Read the owner prompt carefully: luxury vs playful vs B2B vs restaurant vs shop must change nav, hero, about, services, highlights, and faq styles.',
            'Two different owner prompts MUST produce different layout and theme values. Vary nav, hero, about, services, highlights, faq, and contact across generations.',
            'Pick hero/contact variants that fit (banner, center, split, overlap; gradient, light-split, minimal-bar).',
            'Pick layout.services from the full list. Pick layout.faq as accordion or simple. Use different skin values when industry allows.',
            WebsitePromptIndustry::promptIndustryGuidance(),
            WebsiteAiTheme::promptInstructions(),
        ]);
    }

    /**
     * @param  array<int, mixed>  $sections
     * @return list<string>|null
     */
    protected static function sanitizeSectionOrder(array $sections): ?array
    {
        $required = self::canonicalBodySectionOrder();
        $order = [];
        foreach ($sections as $section) {
            $section = strtolower(trim((string) $section));
            if (in_array($section, $required, true) && ! in_array($section, $order, true)) {
                $order[] = $section;
            }
        }

        return count($order) === count($required) ? self::canonicalBodySectionOrder() : null;
    }

    /**
     * Soft fallbacks when AI omits a layout key — inferred from prompt + site type text only.
     *
     * @return array<string, string>
     */
    protected static function inferVariantsFromPrompt(string $text, string $siteType, string $varietyBlob = ''): array
    {
        $industry = WebsitePromptIndustry::detect($text, $siteType);

        if ($industry !== null) {
            $blob = $varietyBlob !== '' ? $varietyBlob : strtolower(trim($text.' '.$siteType));

            return WebsitePromptIndustry::layoutHints($industry, $blob);
        }

        return [];
    }

    /**
     * @param  array<string, mixed>  $layoutConfig
     * @return array<string, mixed>
     */
    protected static function mirrorGlobalLayoutKeys(array $layoutConfig): array
    {
        $global = is_array($layoutConfig['global'] ?? null) ? $layoutConfig['global'] : [];

        foreach ($global as $key => $value) {
            $layoutConfig[$key] = $value;
        }

        if (is_array($layoutConfig['section_backgrounds'] ?? null)) {
            $layoutConfig['section_backgrounds'] = WebsiteSectionBackground::sanitizePerSectionMap($layoutConfig['section_backgrounds']);
        }

        if (! isset($layoutConfig['pages']) || ! is_array($layoutConfig['pages'])) {
            $layoutConfig['pages'] = [];
        }

        return $layoutConfig;
    }

    /**
     * @param  array<string, mixed>  $layoutConfig
     * @return array<string, string>
     */
    protected static function extractOptionalLayoutFromConfig(array $layoutConfig): array
    {
        $extracted = [];

        foreach (self::allowedOptionalLayoutKeys() as $key => $allowed) {
            $value = strtolower(trim((string) ($layoutConfig[$key] ?? '')));
            if ($value !== '' && in_array($value, $allowed, true)) {
                $extracted[$key] = $value;
            }
        }

        return $extracted;
    }

    /**
     * @return string|array<string, string>|null
     */
    protected static function sanitizeOptionalLayoutValue(string $key, mixed $value): string|array|null
    {
        if ($key === 'section_backgrounds' && is_array($value)) {
            $map = WebsiteSectionBackground::sanitizePerSectionMap($value);

            return $map === [] ? null : $map;
        }

        $value = strtolower(trim((string) $value));
        $allowed = self::allowedOptionalLayoutKeys()[$key] ?? [];

        if ($value === '' || ! in_array($value, $allowed, true)) {
            return null;
        }

        return $value;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected static function sanitizePageOverrides(array $overrides, bool $includePhase3 = false): array
    {
        $clean = [];

        foreach (self::allowedVariants($includePhase3) as $key => $allowed) {
            $value = strtolower(trim((string) ($overrides[$key] ?? '')));
            if ($value !== '' && in_array($value, $allowed, true)) {
                $clean[$key] = $value;
            }
        }

        foreach (self::allowedPageVariants($includePhase3) as $key => $allowed) {
            $value = strtolower(trim((string) ($overrides[$key] ?? '')));
            if ($value !== '' && in_array($value, $allowed, true)) {
                $clean[$key] = $value;
            }
        }

        foreach (self::allowedOptionalLayoutKeys() as $key => $allowed) {
            $value = strtolower(trim((string) ($overrides[$key] ?? '')));
            if ($value !== '' && in_array($value, $allowed, true)) {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }

    /**
     * @param  array<string, mixed>  $fromAiPages
     * @param  array<string, string>  $global
     * @param  array<string, string>  $hints
     * @return array<string, array<string, string>>
     */
    protected static function resolvePageLayoutsFromAi(
        array $fromAiPages,
        array $global,
        string $varietyBlob,
        array $hints,
        bool $promptMode,
        bool $includePhase3 = false,
        bool $aiFirstDiversity = false,
        bool $aiComplete = false,
    ): array {
        $pages = [];

        foreach ($fromAiPages as $pageSlug => $pageLayout) {
            if (! is_string($pageSlug) || ! is_array($pageLayout)) {
                continue;
            }

            $slug = strtolower(trim($pageSlug));
            $sanitized = self::sanitizePageOverrides($pageLayout, $includePhase3);

            foreach (self::allowedVariants($includePhase3) as $key => $allowed) {
                $value = strtolower(trim((string) ($pageLayout[$key] ?? '')));
                if ($value !== '' && in_array($value, $allowed, true)) {
                    $sanitized[$key] = $value;
                }
            }

            if ($sanitized !== []) {
                $pages[$slug] = $sanitized;
            }
        }

        if ($pages !== [] || ! $promptMode) {
            return self::ensureDefaultPageLayouts($pages, $global, $varietyBlob, $hints, $includePhase3, $aiFirstDiversity, $aiComplete);
        }

        return self::ensureDefaultPageLayouts([], $global, $varietyBlob, $hints, $includePhase3, $aiFirstDiversity, $aiComplete);
    }

    /**
     * @param  array<string, array<string, string>>  $pages
     * @param  array<string, string>  $global
     * @param  array<string, string>  $hints
     * @return array<string, array<string, string>>
     */
    protected static function ensureDefaultPageLayouts(
        array $pages,
        array $global,
        string $varietyBlob,
        array $hints,
        bool $includePhase3 = false,
        bool $aiFirstDiversity = false,
        bool $aiComplete = false,
    ): array {
        $pageHint = fn (string $key): ?string => $aiFirstDiversity ? null : ($hints[$key] ?? null);

        $aboutIntro = self::pickPageVariant('page_intro', $varietyBlob.'|about', $pageHint('page_intro'), $includePhase3, $aiFirstDiversity);
        $valuesStyle = self::pickPageVariant('values', $varietyBlob.'|values', $pageHint('values'), $includePhase3, $aiFirstDiversity);
        $servicesOnPage = ($aiFirstDiversity && $aiComplete)
            ? (string) ($global['services'] ?? 'image-cards')
            : self::alternateGlobalVariant('services', (string) ($global['services'] ?? 'image-cards'), $varietyBlob.'|services-page', $includePhase3);
        $servicesCta = self::pickPageVariant('services_cta', $varietyBlob.'|services-cta', $pageHint('services_cta'), $includePhase3, $aiFirstDiversity);

        $aboutDefaults = [
            'page_intro' => $pages[WebsiteWizardPagePlan::PAGE_ABOUT]['page_intro'] ?? $aboutIntro,
            'values' => $pages[WebsiteWizardPagePlan::PAGE_ABOUT]['values'] ?? $valuesStyle,
        ];

        $servicesDefaults = [
            'services' => $pages[WebsiteWizardPagePlan::PAGE_SERVICES]['services'] ?? $servicesOnPage,
            'services_cta' => $pages[WebsiteWizardPagePlan::PAGE_SERVICES]['services_cta'] ?? $servicesCta,
        ];

        if ($includePhase3) {
            $aboutDefaults['team'] = $pages[WebsiteWizardPagePlan::PAGE_ABOUT]['team']
                ?? self::pickPageVariant('team', $varietyBlob.'|team', $pageHint('team'), true, $aiFirstDiversity);
            $servicesDefaults['process'] = $pages[WebsiteWizardPagePlan::PAGE_SERVICES]['process']
                ?? self::pickPageVariant('process', $varietyBlob.'|process', $pageHint('process'), true, $aiFirstDiversity);
        }

        $defaults = [
            WebsiteWizardPagePlan::PAGE_ABOUT => array_filter($aboutDefaults),
            WebsiteWizardPagePlan::PAGE_SERVICES => array_filter($servicesDefaults),
        ];

        foreach ($defaults as $slug => $override) {
            if ($override === []) {
                continue;
            }

            $pages[$slug] = array_merge($pages[$slug] ?? [], $override);
        }

        return $pages;
    }

    protected static function pickPageVariant(
        string $key,
        string $seed,
        ?string $hint,
        bool $includePhase3 = false,
        bool $aiFirstDiversity = false,
    ): string {
        $allowed = self::allowedPageVariants($includePhase3)[$key] ?? [];
        if ($allowed === []) {
            return '';
        }

        if (! $aiFirstDiversity && $hint !== null && in_array($hint, $allowed, true)) {
            return $hint;
        }

        return $allowed[self::hashIndex($seed.'|'.$key, count($allowed))];
    }

    protected static function alternateGlobalVariant(string $key, string $current, string $seed, bool $includePhase3 = false): string
    {
        $allowed = self::allowedVariants($includePhase3)[$key] ?? [];
        $alternates = array_values(array_filter($allowed, fn (string $v): bool => $v !== $current));

        if ($alternates === []) {
            return $current;
        }

        return $alternates[self::hashIndex($seed.'|alt', count($alternates))];
    }

    protected static function hashIndex(string $seed, int $count): int
    {
        if ($count <= 0) {
            return 0;
        }

        return abs(crc32($seed)) % $count;
    }
}
