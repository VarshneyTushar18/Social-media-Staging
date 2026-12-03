<?php

namespace Modules\AppWebsiteBuilder\Support;

class WebsiteBrandPalette
{
    public const DEFAULT_PRIMARY = '#5b4dff';

    public static function promptInstructions(): string
    {
        return implode("\n", [
            'Colors must match the owner industry — avoid generic violet #5b4dff unless the brief is explicitly creative/tech purple.',
            'brand_primary: saturated accent hex with strong contrast on white (buttons, icons).',
            'theme.brand_secondary: complementary or deep neutral hex for gradients, hero overlays, and footer (e.g. fashion rose #a33b6b + slate #1e293b; furniture amber #b45309 + stone #292524; spa teal #0d9488 + navy #0f172a).',
            'If the owner names a hex in the brief, use that exact brand_primary.',
        ]);
    }

    /**
     * @return array{primary: string, secondary: string, category: string}
     */
    public static function resolve(
        string $userPrompt,
        string $siteType,
        string $siteName = '',
        string $aiPrimary = '',
        string $aiSecondary = '',
        string $varietySeed = '',
    ): array {
        $blob = strtolower(trim($userPrompt.' '.$siteType.' '.$siteName));
        $explicit = self::extractHexFromText($userPrompt);

        $category = self::inferCategory($blob);
        $pair = self::pickPair($category, $blob, $siteName !== '' ? $siteName : $siteType, $varietySeed);

        $sanitizedAiPrimary = WebsiteLandingAssets::sanitizeHexPublic($aiPrimary, '');
        $sanitizedAiSecondary = WebsiteLandingAssets::sanitizeHexPublic($aiSecondary, '');

        $useAiPrimary = $explicit === null
            && $sanitizedAiPrimary !== ''
            && ! self::isGenericPrimary($sanitizedAiPrimary);

        $primary = $explicit ?? ($useAiPrimary ? $sanitizedAiPrimary : $pair['primary']);

        $useAiSecondary = $useAiPrimary
            && $sanitizedAiSecondary !== ''
            && ! self::isGenericPrimary($sanitizedAiSecondary)
            && $sanitizedAiSecondary !== $sanitizedAiPrimary;

        $secondary = $useAiSecondary
            ? $sanitizedAiSecondary
            : ($pair['secondary'] !== $primary ? $pair['secondary'] : self::complementSecondary($primary));

        return [
            'primary' => WebsiteLandingAssets::sanitizeHexPublic($primary, $pair['primary']),
            'secondary' => WebsiteLandingAssets::sanitizeHexPublic($secondary, self::complementSecondary($primary)),
            'category' => $category,
        ];
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    public static function applyToContent(array $content, string $siteType, string $userPrompt = ''): array
    {
        $userPrompt = trim($userPrompt);
        if ($userPrompt === '' && filled($content['user_prompt'] ?? null)) {
            $userPrompt = trim((string) $content['user_prompt']);
        }

        if (data_get($content, 'theme.palette_locked') === true) {
            return $content;
        }

        $existingPrimary = WebsiteLandingAssets::sanitizeHexPublic((string) ($content['brand_primary'] ?? ''), '');
        $fromTemplate = ($content['source'] ?? '') === 'template' && filled($content['template_id'] ?? null);
        $promptDriven = ($content['generation_mode'] ?? '') === 'prompt'
            || ($content['source'] ?? '') === 'ai'
            || $userPrompt !== '';

        if ($fromTemplate && $existingPrimary !== '' && ! self::isGenericPrimary($existingPrimary)) {
            return $content;
        }

        if (! $promptDriven && $existingPrimary !== '' && ! self::isGenericPrimary($existingPrimary)) {
            return $content;
        }

        $theme = is_array($content['theme'] ?? null) ? $content['theme'] : [];
        $aiSecondary = (string) ($theme['brand_secondary'] ?? '');

        $varietySeed = trim((string) ($content['layout_variety_seed'] ?? ''));

        $resolved = self::resolve(
            $userPrompt,
            $siteType,
            (string) ($content['site_name'] ?? ''),
            (string) ($content['brand_primary'] ?? ''),
            $aiSecondary,
            $varietySeed,
        );

        $content['brand_primary'] = $resolved['primary'];
        $content['brand_palette_category'] = $resolved['category'];

        if (is_array($content['theme'] ?? null)) {
            $content['theme']['brand_secondary'] = $resolved['secondary'];
        }

        return $content;
    }

    public static function isGenericPrimary(string $hex): bool
    {
        $hex = strtolower(ltrim(trim($hex), '#'));
        if ($hex === '') {
            return true;
        }

        $normalized = '#'.(strlen($hex) === 3
            ? $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2]
            : substr($hex, 0, 6));

        return in_array($normalized, [
            self::DEFAULT_PRIMARY,
            '#6366f1',
            '#7c3aed',
            '#8b5cf6',
        ], true);
    }

    public static function extractHexFromText(string $text): ?string
    {
        if (preg_match('/#([0-9a-f]{6})\b/i', $text, $m) === 1) {
            return WebsiteLandingAssets::sanitizeHexPublic('#'.$m[1], self::DEFAULT_PRIMARY);
        }

        if (preg_match('/#([0-9a-f]{3})\b/i', $text, $m) === 1) {
            $h = strtolower($m[1]);
            $expanded = '#'.$h[0].$h[0].$h[1].$h[1].$h[2].$h[2];

            return WebsiteLandingAssets::sanitizeHexPublic($expanded, self::DEFAULT_PRIMARY);
        }

        return null;
    }

    public static function inferCategoryFromText(string $text): string
    {
        return self::inferCategory(strtolower(trim($text)));
    }

    /**
     * Wizard logo step: infer accent hex from site name + logo prompt (phase 3 v2).
     */
    public static function wizardLogoBrandHex(string $siteName, string $logoPrompt): string
    {
        if (! config('website_builder.design_v2', true) || ! config('website_builder.design_v2_phase3', true)) {
            return self::DEFAULT_PRIMARY;
        }

        $blob = strtolower(trim($siteName.' '.$logoPrompt));
        $category = self::inferCategory($blob);

        if ($category === 'general') {
            return self::DEFAULT_PRIMARY;
        }

        $pair = self::pickPair($category, $blob, $siteName !== '' ? $siteName : 'logo', '');

        return WebsiteLandingAssets::sanitizeHexPublic($pair['primary'], self::DEFAULT_PRIMARY);
    }

    protected static function inferCategory(string $blob): string
    {
        $rules = [
            'fashion' => '/\b(fashion|apparel|clothing|wardrobe|boutique|streetwear|couture|pixxora)\b/',
            'furniture' => '/\b(furniture|interior|decor|home\s?living|showroom|sofa|modular)\b/',
            'beauty' => '/\b(beauty|salon|spa|cosmetic|skincare|makeup|nail|barber)\b/',
            'restaurant' => '/\b(restaurant|cafe|café|bakery|bistro|dining|food|chef|menu|pizza)\b/',
            'health' => '/\b(health|medical|clinic|dental|doctor|wellness|therapy|pharma)\b/',
            'fitness' => '/\b(fitness|gym|yoga|pilates|workout|crossfit|trainer)\b/',
            'tech' => '/\b(tech|saas|software|startup|platform|cloud|cyber|it\s+service|developer)\b/',
            'finance' => '/\b(finance|fintech|accounting|investment|bank|insurance|wealth)\b/',
            'legal' => '/\b(law|legal|attorney|lawyer|solicitor)\b/',
            'realestate' => '/\b(real\s?estate|realtor|property|homes?\s+for\s+sale)\b/',
            'automotive' => '/\b(auto|automotive|car\s+dealer|garage|mechanic|motors?)\b/',
            'education' => '/\b(school|education|tutor|academy|university|learning|course)\b/',
            'kids' => '/\b(kids?|children|nursery|daycare|toy|playful)\b/',
            'luxury' => '/\b(luxury|premium|exclusive|jewell?ery|high[\s-]end)\b/',
            'eco' => '/\b(eco|organic|sustainable|green|solar|environment)\b/',
            'pet' => '/\b(pet|dog|cat|groom|veterinar|puppy|kitten)\b/',
            'cleaning' => '/\b(clean|maid|janitorial|housekeep)\b/',
            'trades' => '/\b(contractor|plumb|electric|hvac|roof|landscap|construction)\b/',
            'creative' => '/\b(agency|studio|design|photography|portfolio|creative|brand)\b/',
            'ecommerce' => '/\b(ecommerce|e-commerce|online\s+store|shop|retail|marketplace)\b/',
            'gaming' => '/\b(gaming|gamer|esports|video\s+game|arcade)\b/',
        ];

        foreach ($rules as $category => $pattern) {
            if (preg_match($pattern, $blob) === 1) {
                return $category;
            }
        }

        $niche = WebsiteTemplates::resolveLocalNiche($blob);
        if (in_array($niche, ['pet', 'cleaning', 'beauty', 'trades'], true)) {
            return $niche;
        }

        if (preg_match('/\b(restaurant|cafe|café|food|dining|bistro|bakery|pizza|menu|chef)\b/', $blob) === 1) {
            return 'restaurant';
        }

        if (preg_match('/\b(studio|agency|design|photography|portfolio|artist|creative)\b/', $blob) === 1) {
            return 'creative';
        }

        if (preg_match('/\b(ecommerce|e-commerce|online\s+store|shop|retail|marketplace)\b/', $blob) === 1) {
            return 'ecommerce';
        }

        return 'general';
    }

    /**
     * @return array{primary: string, secondary: string}
     */
    protected static function pickPair(string $category, string $seedBlob, string $seedLabel, string $varietySeed = ''): array
    {
        $palettes = self::palettesForCategory($category);
        $paletteSeed = $seedBlob.'|'.$seedLabel.'|palette';
        if (trim($varietySeed) !== '') {
            $paletteSeed .= '|'.trim($varietySeed);
        }

        $index = abs(crc32($paletteSeed)) % count($palettes);

        return $palettes[$index];
    }

    /**
     * @return list<array{primary: string, secondary: string}>
     */
    protected static function palettesForCategory(string $category): array
    {
        return match ($category) {
            'fashion' => [
                ['primary' => '#a33b6b', 'secondary' => '#1e293b'],
                ['primary' => '#be185d', 'secondary' => '#312e81'],
                ['primary' => '#9d174d', 'secondary' => '#0f172a'],
            ],
            'furniture' => [
                ['primary' => '#b45309', 'secondary' => '#292524'],
                ['primary' => '#ca8a04', 'secondary' => '#1c1917'],
                ['primary' => '#78716c', 'secondary' => '#1e3a2f'],
            ],
            'beauty' => [
                ['primary' => '#db2777', 'secondary' => '#4c1d95'],
                ['primary' => '#c026d3', 'secondary' => '#312e81'],
                ['primary' => '#e11d48', 'secondary' => '#1e1b4b'],
            ],
            'restaurant' => [
                ['primary' => '#c2410c', 'secondary' => '#292524'],
                ['primary' => '#b91c1c', 'secondary' => '#1c1917'],
                ['primary' => '#ca8a04', 'secondary' => '#365314'],
            ],
            'health' => [
                ['primary' => '#0d9488', 'secondary' => '#0f172a'],
                ['primary' => '#0284c7', 'secondary' => '#134e4a'],
                ['primary' => '#059669', 'secondary' => '#1e3a5f'],
            ],
            'fitness' => [
                ['primary' => '#dc2626', 'secondary' => '#0f172a'],
                ['primary' => '#ea580c', 'secondary' => '#171717'],
                ['primary' => '#16a34a', 'secondary' => '#1e293b'],
            ],
            'tech' => [
                ['primary' => '#2563eb', 'secondary' => '#0f172a'],
                ['primary' => '#0891b2', 'secondary' => '#1e1b4b'],
                ['primary' => '#4f46e5', 'secondary' => '#0c4a6e'],
            ],
            'finance' => [
                ['primary' => '#1d4ed8', 'secondary' => '#0f172a'],
                ['primary' => '#047857', 'secondary' => '#1e293b'],
                ['primary' => '#334155', 'secondary' => '#0f766e'],
            ],
            'legal' => [
                ['primary' => '#1e3a8a', 'secondary' => '#422006'],
                ['primary' => '#1e293b', 'secondary' => '#78350f'],
                ['primary' => '#312e81', 'secondary' => '#1c1917'],
            ],
            'realestate' => [
                ['primary' => '#0369a1', 'secondary' => '#1e293b'],
                ['primary' => '#0f766e', 'secondary' => '#292524'],
                ['primary' => '#1d4ed8', 'secondary' => '#365314'],
            ],
            'automotive' => [
                ['primary' => '#dc2626', 'secondary' => '#171717'],
                ['primary' => '#1d4ed8', 'secondary' => '#0f172a'],
                ['primary' => '#ca8a04', 'secondary' => '#1c1917'],
            ],
            'education' => [
                ['primary' => '#2563eb', 'secondary' => '#7c2d12'],
                ['primary' => '#7c3aed', 'secondary' => '#0f172a'],
                ['primary' => '#0891b2', 'secondary' => '#312e81'],
            ],
            'kids' => [
                ['primary' => '#ea580c', 'secondary' => '#1d4ed8'],
                ['primary' => '#16a34a', 'secondary' => '#7c3aed'],
                ['primary' => '#db2777', 'secondary' => '#0284c7'],
            ],
            'luxury' => [
                ['primary' => '#a16207', 'secondary' => '#0f172a'],
                ['primary' => '#1c1917', 'secondary' => '#78350f'],
                ['primary' => '#881337', 'secondary' => '#1e1b4b'],
            ],
            'eco' => [
                ['primary' => '#15803d', 'secondary' => '#365314'],
                ['primary' => '#0d9488', 'secondary' => '#14532d'],
                ['primary' => '#65a30d', 'secondary' => '#1e3a2f'],
            ],
            'pet' => [
                ['primary' => '#0d9488', 'secondary' => '#7c2d12'],
                ['primary' => '#2563eb', 'secondary' => '#14532d'],
                ['primary' => '#ea580c', 'secondary' => '#1e3a8a'],
            ],
            'cleaning' => [
                ['primary' => '#0284c7', 'secondary' => '#0f172a'],
                ['primary' => '#059669', 'secondary' => '#1e293b'],
                ['primary' => '#0ea5e9', 'secondary' => '#134e4a'],
            ],
            'trades' => [
                ['primary' => '#ea580c', 'secondary' => '#1e293b'],
                ['primary' => '#ca8a04', 'secondary' => '#0f172a'],
                ['primary' => '#2563eb', 'secondary' => '#292524'],
            ],
            'creative' => [
                ['primary' => '#7c3aed', 'secondary' => '#0f172a'],
                ['primary' => '#db2777', 'secondary' => '#1e1b4b'],
                ['primary' => '#0891b2', 'secondary' => '#312e81'],
            ],
            'ecommerce' => [
                ['primary' => '#e11d48', 'secondary' => '#1e293b'],
                ['primary' => '#2563eb', 'secondary' => '#881337'],
                ['primary' => '#059669', 'secondary' => '#1e1b4b'],
            ],
            'gaming' => [
                ['primary' => '#7c3aed', 'secondary' => '#06b6d4'],
                ['primary' => '#db2777', 'secondary' => '#1e1b4b'],
                ['primary' => '#22c55e', 'secondary' => '#312e81'],
            ],
            default => [
                ['primary' => '#2563eb', 'secondary' => '#0f172a'],
                ['primary' => '#0d9488', 'secondary' => '#1e293b'],
                ['primary' => '#c026d3', 'secondary' => '#312e81'],
                ['primary' => '#ea580c', 'secondary' => '#1e3a8a'],
                ['primary' => '#059669', 'secondary' => '#422006'],
            ],
        };
    }

    protected static function complementSecondary(string $primary): string
    {
        return WebsiteAiTheme::shiftHexPublic($primary);
    }
}