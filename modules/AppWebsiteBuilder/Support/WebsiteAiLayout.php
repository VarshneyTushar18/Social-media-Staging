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
     * @return array<string, list<string>>
     */
    public static function allowedVariants(): array
    {
        return [
            'nav' => ['light', 'dark', 'minimal'],
            'hero' => ['split', 'center', 'banner', 'overlap'],
            'about' => ['split', 'split-reverse', 'stack'],
            'services' => ['image-cards', 'feature-list', 'icon-row', 'product-grid', 'menu-rows'],
            'highlights' => ['icon-cards', 'stat-row', 'list-check'],
            'faq' => ['accordion', 'simple'],
            'contact' => ['gradient', 'light-split', 'minimal-bar'],
        ];
    }

    /**
     * @param  array<string, mixed>  $layoutFromAi
     * @return array<string, mixed>
     */
    /**
     * @param  array<string, mixed>  $layoutFromAi
     */
    public static function isComplete(array $layoutFromAi): bool
    {
        foreach (array_keys(self::allowedVariants()) as $key) {
            $value = strtolower(trim((string) ($layoutFromAi[$key] ?? '')));
            if ($value === '' || ! in_array($value, self::allowedVariants()[$key], true)) {
                return false;
            }
        }

        if (! is_array($layoutFromAi['sections'] ?? null)) {
            return false;
        }

        return self::sanitizeSectionOrder($layoutFromAi['sections']) !== null;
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
    ): array {
        $userPrompt = trim($userPrompt);
        $promptMode = $userPrompt !== '';
        $varietySeed = trim($varietySeed);
        if ($varietySeed === '') {
            $varietySeed = bin2hex(random_bytes(8));
        }

        $seed = $promptMode ? $userPrompt : trim($siteType);
        $varietyBlob = $seed.'|'.$varietySeed;
        $hints = self::inferVariantsFromPrompt($seed, $siteType);

        $config = [
            'template_key' => 'ai-prompt',
            'source' => 'ai',
            'from_template' => false,
            'sections' => self::canonicalBodySectionOrder(),
            'layout_source' => self::isComplete($layoutFromAi) ? 'ai' : 'inferred',
            'layout_variety_seed' => $varietySeed,
        ];

        foreach (self::allowedVariants() as $key => $allowed) {
            $fromAi = strtolower(trim((string) ($layoutFromAi[$key] ?? '')));
            if ($fromAi !== '' && in_array($fromAi, $allowed, true)) {
                $config[$key] = $fromAi;

                continue;
            }

            if (isset($hints[$key]) && in_array($hints[$key], $allowed, true)) {
                $config[$key] = $hints[$key];

                continue;
            }

            if ($promptMode) {
                $config[$key] = $allowed[self::hashIndex($varietyBlob.'|'.$key, count($allowed))];
            } else {
                $config[$key] = $allowed[self::hashIndex($varietyBlob.'|'.$siteType.'|'.$key, count($allowed))];
            }
        }

        $config['sections'] = self::canonicalBodySectionOrder();

        if (self::isComplete($layoutFromAi)) {
            $config['layout_source'] = 'ai';
        } elseif ($promptMode && $hints !== []) {
            $config['layout_source'] = 'prompt_inferred';
        }

        $skinFromAi = strtolower(trim((string) ($layoutFromAi['skin'] ?? '')));
        $allowedSkins = self::allowedSkins();
        if ($skinFromAi !== '' && in_array($skinFromAi, $allowedSkins, true)) {
            $config['skin'] = $skinFromAi;
        } else {
            $config['skin'] = self::inferSkin($varietyBlob.($promptMode ? '' : '|'.$siteType), $siteType);
        }

        if ($promptMode
            && ! WebsitePromptImagePipeline::isAdminAiImagesEnabled()
            && in_array((string) ($config['services'] ?? ''), ['image-cards', 'product-grid'], true)) {
            $config['services'] = 'icon-row';
        }

        return $config;
    }

    /**
     * @param  array<string, mixed>  $layout
     * @param  array<string, mixed>  $patch
     * @return array<string, mixed>
     */
    public static function patchLayout(array $layout, array $patch): array
    {
        $layout = is_array($layout) ? $layout : [];

        foreach (self::allowedVariants() as $key => $allowed) {
            if (! array_key_exists($key, $patch)) {
                continue;
            }

            $value = strtolower(trim((string) $patch[$key]));

            if ($value !== '' && in_array($value, $allowed, true)) {
                $layout[$key] = $value;
            }
        }

        if (array_key_exists('skin', $patch)) {
            $skin = preg_replace('/[^a-z0-9-]/', '', strtolower(trim((string) $patch['skin'])));

            if ($skin !== '' && in_array($skin, self::allowedSkins(), true)) {
                $layout['skin'] = $skin;
            }
        }

        return $layout;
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

    public static function inferSkin(string $userPrompt, string $siteType): string
    {
        $blob = strtolower(trim($userPrompt.' '.$siteType));

        if (preg_match('/\b(restaurant|cafe|food|delivery|dining|bistro|bakery|catering|pizza)\b/', $blob)) {
            return 'marketplace';
        }

        if (preg_match('/\b(saas|software|app|platform|tech|startup|ai)\b/', $blob)) {
            return 'saas';
        }

        if (preg_match('/\b(agency|creative|studio|portfolio|photography|design)\b/', $blob)) {
            return 'studio';
        }

        if (preg_match('/\b(luxury|boutique|fashion|elegant|wedding|bridal|spa)\b/', $blob)) {
            return 'luxury';
        }

        if (preg_match('/\b(deals|flash|bold|ads|gym|fitness|nightlife|bar)\b/', $blob)) {
            return 'pulse';
        }

        if (preg_match('/\b(cleaning|plumber|electrician|contractor|business|corporate|b2b|consulting)\b/', $blob)) {
            return 'corporate';
        }

        if (preg_match('/\b(minimal|modern|wellness|glass)\b/', $blob)) {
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

        return implode("\n", [
            'This is prompt-only generation — do NOT copy any pre-made website template, template gallery id, or fixed layout preset.',
            'Required "layout" object with ALL keys set from the owner instructions: '.$variants.'.',
            'layout.sections: MUST be exactly this order — about, services, highlights, faq, contact (each once).',
            'Read the owner prompt carefully: luxury vs playful vs B2B vs restaurant vs shop must change nav, hero, services, highlights, and faq styles.',
            'Two different owner prompts MUST produce different layout and theme values. Vary nav, hero, about, services, highlights, faq, and contact across generations.',
            'When AI images are enabled: up to 4 images (logo mark, hero background, about, contact). Pick hero/contact variants that fit (banner, center, split, overlap; gradient, light-split, minimal-bar).',
            'Pick layout.services from the full list (image-cards and product-grid suit shops with photos; icon-row, feature-list, menu-rows suit icon-only).',
            'Pick layout.faq as accordion or simple based on brief. Use different skin values when industry allows.',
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
    protected static function inferVariantsFromPrompt(string $text, string $siteType): array
    {
        $blob = strtolower($text.' '.$siteType);
        $hints = [];

        if (preg_match('/\b(ecommerce|e-commerce|online store|shop|retail|marketplace|boutique)\b/', $blob)) {
            if (preg_match('/\b(luxury|premium|elegant|boutique|fashion)\b/', $blob)) {
                $hints['nav'] = 'minimal';
                $hints['hero'] = 'overlap';
                $hints['services'] = 'image-cards';
            } elseif (preg_match('/\b(b2b|wholesale|industrial)\b/', $blob)) {
                $hints['hero'] = 'banner';
                $hints['services'] = 'feature-list';
                $hints['highlights'] = 'stat-row';
            } else {
                $hints['services'] = 'product-grid';
            }
        }

        if (preg_match('/\b(restaurant|cafe|food|dining|bistro|bakery|menu|catering|pizza|bar)\b/', $blob)) {
            $hints['hero'] = 'banner';
            $hints['services'] = 'menu-rows';
            $hints['highlights'] = 'list-check';
            $hints['contact'] = 'light-split';
        }

        if (preg_match('/\b(agency|studio|design|creative|portfolio|photography|artist)\b/', $blob)) {
            $hints['nav'] = 'minimal';
            $hints['hero'] = 'overlap';
            $hints['about'] = 'stack';
            $hints['contact'] = 'minimal-bar';
        }

        if (preg_match('/\b(cleaning|plumber|electrician|contractor|construction|landscap|trades|hvac|roofing)\b/', $blob)) {
            $hints['hero'] = 'banner';
            $hints['services'] = 'feature-list';
            $hints['highlights'] = 'stat-row';
            $hints['about'] = 'split-reverse';
        }

        if (preg_match('/\b(luxury|premium|upscale|elegant|vip|exclusive)\b/', $blob)) {
            $hints['nav'] = 'dark';
            $hints['hero'] = 'center';
            $hints['contact'] = 'gradient';
        }

        if (preg_match('/\b(saas|startup|software|app|tech|platform)\b/', $blob)) {
            $hints['nav'] = 'dark';
            $hints['hero'] = 'split';
            $hints['services'] = 'feature-list';
            $hints['highlights'] = 'icon-cards';
        }

        if (preg_match('/\b(salon|spa|beauty|wellness|grooming|pet)\b/', $blob)) {
            $hints['hero'] = 'split';
            $hints['services'] = 'image-cards';
            $hints['highlights'] = 'list-check';
        }

        return $hints;
    }

    protected static function hashIndex(string $seed, int $count): int
    {
        if ($count <= 0) {
            return 0;
        }

        return abs(crc32($seed)) % $count;
    }
}
