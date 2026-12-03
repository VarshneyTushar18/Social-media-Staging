<?php

namespace Modules\AppWebsiteBuilder\Support;

class WebsiteAiTheme
{
    /**
     * @return array<string, list<string>>
     */
    public static function allowedOptions(): array
    {
        return [
            'surface' => ['light', 'dark', 'warm', 'cool'],
            'heading_weight' => ['normal', 'bold', 'black'],
            'card_style' => ['bordered', 'flat', 'elevated', 'glass'],
            'cta_style' => ['pill', 'rounded', 'square'],
            'section_rhythm' => ['airy', 'default', 'compact'],
            'font_pair' => WebsiteFontPairs::allowedIds(),
        ];
    }

    /**
     * @param  array<string, mixed>  $fromAi
     * @return array<string, mixed>
     */
    public static function resolve(
        array $fromAi,
        string $userPrompt,
        string $brandPrimary,
        string $editInstruction = '',
        string $varietySeed = '',
    ): array {
        $userPrompt = trim($userPrompt);
        $editInstruction = trim($editInstruction);
        $varietySeed = trim($varietySeed);
        $hintBlob = $userPrompt;

        if ($editInstruction !== '') {
            $hintBlob = $hintBlob !== '' ? $hintBlob."\n".$editInstruction : $editInstruction;
        }

        $userExplicit = WebsiteAiLayout::inferExplicitUserLayoutChoices($userPrompt);
        $hints = self::inferFromPrompt($hintBlob);
        $theme = ['source' => 'ai'];

        foreach (self::allowedOptions() as $key => $allowed) {
            if ($key === 'font_pair') {
                $value = strtolower(trim((string) ($fromAi[$key] ?? '')));
                if ($value !== '' && in_array($value, $allowed, true)) {
                    $theme[$key] = $value;
                }

                continue;
            }

            $fromUser = strtolower(trim((string) ($userExplicit[$key] ?? '')));
            if ($fromUser !== '' && in_array($fromUser, $allowed, true)) {
                $theme[$key] = $fromUser;

                continue;
            }

            $value = strtolower(trim((string) ($fromAi[$key] ?? '')));
            if ($value !== '' && in_array($value, $allowed, true)) {
                $theme[$key] = $value;

                continue;
            }

            if (isset($hints[$key]) && in_array($hints[$key], $allowed, true)) {
                $theme[$key] = $hints[$key];

                continue;
            }

            $hashSeed = ($userPrompt !== '' ? $userPrompt : $brandPrimary).'|theme|'.$key;
            if ($varietySeed !== '') {
                $hashSeed .= '|'.$varietySeed;
            }

            $theme[$key] = $allowed[self::hashIndex($hashSeed, count($allowed))];
        }

        $secondary = (string) ($fromAi['brand_secondary'] ?? '');
        $theme['brand_secondary'] = WebsiteLandingAssets::sanitizeHexPublic(
            $secondary !== '' ? $secondary : self::shiftHex($brandPrimary),
            self::shiftHex($brandPrimary)
        );

        return $theme;
    }

    public static function promptInstructions(): string
    {
        $options = collect(self::allowedOptions())
            ->map(fn (array $list, string $key) => $key.': '.implode('|', $list))
            ->implode('; ');

        return implode("\n", [
            'Required "theme" object derived ONLY from the owner brief (never from a template catalog): '.$options.'.',
            'theme.brand_secondary: hex color complementing brand_primary.',
            'Examples: luxury jewellery → surface dark, heading_weight black, card_style glass; kids party → surface warm, cta_style pill, section_rhythm airy; trades → surface light, card_style bordered, heading_weight bold.',
            WebsitePromptIndustry::promptIndustryGuidance(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $theme
     * @return array<string, string>
     */
    public static function cssVariables(array $theme, string $brandPrimary): array
    {
        return WebsiteThemeTokens::cssVariablesFromTheme($theme, $brandPrimary);
    }

    /**
     * @param  array<string, mixed>  $theme
     * @return list<string>
     */
    public static function bodyClasses(array $theme): array
    {
        $classes = ['lp-theme-prompt'];

        $surface = (string) ($theme['surface'] ?? 'light');
        $classes[] = 'lp-surface-'.$surface;

        foreach (['heading_weight', 'card_style', 'cta_style', 'section_rhythm'] as $key) {
            $value = (string) ($theme[$key] ?? '');
            if ($value !== '') {
                $classes[] = 'lp-'.$key.'-'.$value;
            }
        }

        return $classes;
    }

    /**
     * @return array<string, string>
     */
    protected static function inferFromPrompt(string $text): array
    {
        $blob = strtolower($text);
        $industry = WebsitePromptIndustry::detect($text, '');
        $hints = $industry !== null ? WebsitePromptIndustry::themeHints($industry) : [];

        if (preg_match('/\b(luxury|premium|elegant|exclusive|jewell?ery|night|dark|moody|editorial)\b/', $blob)) {
            $hints['surface'] = 'dark';
            $hints['heading_weight'] = 'black';
            $hints['card_style'] = 'glass';
            $hints['cta_style'] = 'square';
        }

        if (preg_match('/\b(kids?|playful|fun|party|bright|colorful|family)\b/', $blob)) {
            $hints['surface'] = 'warm';
            $hints['heading_weight'] = 'bold';
            $hints['card_style'] = 'elevated';
            $hints['cta_style'] = 'pill';
            $hints['section_rhythm'] = 'airy';
        }

        if (preg_match('/\b(cafe|bakery|artisan|handmade|organic|farm)\b/', $blob)) {
            $hints['surface'] = 'warm';
            $hints['card_style'] = 'bordered';
            $hints['section_rhythm'] = 'default';
        }

        if (preg_match('/\b(tech|saas|startup|software|platform|b2b)\b/', $blob)) {
            $hints['surface'] = 'cool';
            $hints['heading_weight'] = 'bold';
            $hints['card_style'] = 'flat';
            $hints['cta_style'] = 'rounded';
        }

        if (preg_match('/\b(spa|wellness|calm|yoga|meditation)\b/', $blob)
            && ! preg_match('/\b(?:medical|clinic|hospital|dental|doctor|physician|healthcare)\b/', $blob)) {
            $hints['surface'] = $hints['surface'] ?? 'cool';
            $hints['card_style'] = $hints['card_style'] ?? 'flat';
            $hints['section_rhythm'] = $hints['section_rhythm'] ?? 'airy';
            $hints['cta_style'] = $hints['cta_style'] ?? 'pill';
        }

        if (preg_match('/\b(trad(es|e)|contractor|plumb|electric|cleaning|industrial)\b/', $blob)) {
            $hints['surface'] = 'light';
            $hints['heading_weight'] = 'bold';
            $hints['card_style'] = 'bordered';
            $hints['cta_style'] = 'rounded';
            $hints['section_rhythm'] = 'compact';
        }

        if (preg_match('/\b(blue|navy|teal|cool tone|cool color)\b/', $blob)) {
            $hints['surface'] = 'cool';
        }

        if (preg_match('/\b(orange|warm tone|warm color|red theme|earth tone|sunset)\b/', $blob)) {
            $hints['surface'] = 'warm';
        }

        if (preg_match('/\b(dark mode|dark theme|dark ui|dark background|black theme|moody)\b/', $blob)) {
            $hints['surface'] = 'dark';
            $hints['card_style'] = $hints['card_style'] ?? 'glass';
        }

        if (preg_match('/\b(light mode|light theme|light background|bright ui)\b/', $blob)) {
            $hints['surface'] = 'light';
        }

        if (preg_match('/\b(color pattern|color scheme|colour scheme|palette|whole site color|rebrand color)\b/', $blob)) {
            $hints['card_style'] = $hints['card_style'] ?? 'elevated';
            $hints['cta_style'] = $hints['cta_style'] ?? 'pill';
        }

        if (preg_match('/\b(glass|glassmorphism|frosted)\b/', $blob)) {
            $hints['card_style'] = 'glass';
        }

        if (preg_match('/\b(spacious|airy|more whitespace)\b/', $blob)) {
            $hints['section_rhythm'] = 'airy';
        }

        if (preg_match('/\b(compact|dense|tight spacing)\b/', $blob)) {
            $hints['section_rhythm'] = 'compact';
        }

        return $hints;
    }

    public static function shiftHexPublic(string $hex): string
    {
        return self::shiftHex($hex);
    }

    protected static function shiftHex(string $hex): string
    {
        $hex = WebsiteLandingAssets::sanitizeHexPublic($hex, '#5b4dff');
        $raw = ltrim($hex, '#');
        if (strlen($raw) !== 6) {
            return '#1e293b';
        }

        $r = hexdec(substr($raw, 0, 2));
        $g = hexdec(substr($raw, 2, 2));
        $b = hexdec(substr($raw, 4, 2));

        $r = max(0, min(255, (int) round($r * 0.55)));
        $g = max(0, min(255, (int) round($g * 0.55)));
        $b = max(0, min(255, (int) round($b * 0.55)));

        return sprintf('#%02x%02x%02x', $r, $g, $b);
    }

    protected static function hashIndex(string $seed, int $count): int
    {
        if ($count <= 0) {
            return 0;
        }

        return abs(crc32($seed)) % $count;
    }
}
