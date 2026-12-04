<?php

namespace Modules\AppWebsiteBuilder\Support;

use Illuminate\Support\Facades\Log;

/**
 * V2-only theme/layout compatibility fixes after AI shell + PHP resolve.
 */
final class WebsiteAiStyleCompatibility
{
    /**
     * Font pairs that fit each skin (AI value kept when in this list).
     *
     * @var array<string, list<string>>
     */
    public const FONT_PAIRS_BY_SKIN = [
        'corporate' => ['inter', 'tech', 'bold'],
        'marketplace' => ['friendly', 'inter', 'bold'],
        'saas' => ['tech', 'inter', 'bold'],
        'glass' => ['tech', 'inter', 'elegant'],
        'luxury' => ['elegant', 'editorial'],
        'studio' => ['editorial', 'elegant', 'inter'],
        'pulse' => ['bold', 'tech', 'inter'],
        'modern' => ['inter', 'tech', 'friendly'],
    ];

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public static function apply(array $payload, string $varietySeed = ''): array
    {
        if ((int) ($payload['design_version'] ?? 0) !== 2) {
            return $payload;
        }

        $varietySeed = trim($varietySeed);
        if ($varietySeed === '') {
            $varietySeed = (string) ($payload['layout_variety_seed'] ?? 'style-fix');
        }

        $layout = is_array($payload['layout_config'] ?? null) ? $payload['layout_config'] : [];
        $skin = WebsiteAiLayout::readStoredSkin($layout)
            ?? preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($layout['skin'] ?? 'modern')));

        $theme = is_array($payload['theme'] ?? null) ? $payload['theme'] : [];
        /** @var list<string> $fixes */
        $fixes = is_array($theme['style_fixes'] ?? null) ? $theme['style_fixes'] : [];

        $surface = strtolower(trim((string) ($theme['surface'] ?? 'light')));

        // 1. luxury skin
        if ($skin === 'luxury') {
            $cta = strtolower(trim((string) ($theme['cta_style'] ?? '')));
            if ($cta === 'pill') {
                $replacement = self::pickAmong(['square', 'rounded'], $varietySeed, 'luxury_cta');
                $theme['cta_style'] = $replacement;
                $fixes[] = 'luxury:cta_style:pill->'.$replacement;
            }

            $heading = strtolower(trim((string) ($theme['heading_weight'] ?? '')));
            if ($heading === 'black') {
                $replacement = self::pickAmong(['bold', 'normal'], $varietySeed, 'luxury_heading');
                $theme['heading_weight'] = $replacement;
                $fixes[] = 'luxury:heading_weight:black->'.$replacement;
            }
        }

        // 2. saas / pulse / glass on dark surface + bordered cards
        if (in_array($skin, ['saas', 'pulse', 'glass'], true) && $surface === 'dark') {
            $card = strtolower(trim((string) ($theme['card_style'] ?? '')));
            if ($card === 'bordered') {
                $replacement = self::pickAmong(['elevated', 'glass'], $varietySeed, 'dark_skin_card');
                $theme['card_style'] = $replacement;
                $fixes[] = $skin.':dark:card_style:bordered->'.$replacement;
            }
        }

        // 3. glass skin cannot use flat cards
        if ($skin === 'glass') {
            $card = strtolower(trim((string) ($theme['card_style'] ?? '')));
            if ($card === 'flat') {
                $replacement = self::pickAmong(['glass', 'elevated', 'bordered'], $varietySeed, 'glass_skin_card');
                $theme['card_style'] = $replacement;
                $fixes[] = 'glass:card_style:flat->'.$replacement;
            }
        }

        // 4. marketplace skin cannot use square CTAs
        if ($skin === 'marketplace') {
            $cta = strtolower(trim((string) ($theme['cta_style'] ?? '')));
            if ($cta === 'square') {
                $replacement = self::pickAmong(['rounded', 'pill'], $varietySeed, 'marketplace_cta');
                $theme['cta_style'] = $replacement;
                $fixes[] = 'marketplace:cta_style:square->'.$replacement;
            }
        }

        // 5. font_pair must fit skin
        $pair = WebsiteFontPairs::sanitizeId((string) ($theme['font_pair'] ?? ''));
        $allowedFonts = self::FONT_PAIRS_BY_SKIN[$skin] ?? WebsiteFontPairs::allowedIds();
        if ($pair === '' || ! in_array($pair, $allowedFonts, true)) {
            $replacement = self::pickAmong(
                $allowedFonts !== [] ? $allowedFonts : [WebsiteFontPairs::defaultForSkin($skin)],
                $varietySeed,
                'font_pair_'.$skin,
            );
            if ($pair !== $replacement) {
                $from = $pair !== '' ? $pair : 'missing';
                $fixes[] = 'font_pair:'.$from.'->'.$replacement.' (skin '.$skin.')';
            }
            $theme['font_pair'] = $replacement;
        }

        if (WebsiteDesignDiversity::contentHasDiversity($payload)) {
            $mood = WebsiteTypographyMood::sanitizeMood(
                (string) data_get($payload, 'design_intent.typography_mood', ''),
            );
            if ($mood !== '') {
                $currentPair = WebsiteFontPairs::sanitizeId((string) ($theme['font_pair'] ?? ''));
                $harmonized = WebsiteTypographyMood::harmonizeFontPair(
                    $mood,
                    $currentPair,
                    $allowedFonts,
                    $varietySeed,
                );
                if ($harmonized !== '' && $harmonized !== $currentPair) {
                    $fixes[] = 'typography_mood:'.$mood.':font_pair:'.$currentPair.'->'.$harmonized;
                    $theme['font_pair'] = $harmonized;
                }
            }
        }

        if ($fixes !== []) {
            $theme['style_fixes'] = array_values($fixes);
            $payload['theme'] = $theme;

            Log::warning('Website AI style compatibility adjusted theme values.', [
                'fixes' => $fixes,
                'skin' => $skin,
                'surface' => $surface,
            ]);
        } else {
            unset($theme['style_fixes']);
            $payload['theme'] = $theme;
        }

        return $payload;
    }

    /**
     * @param  list<string>  $options
     */
    public static function pickAmong(array $options, string $seed, string $key): string
    {
        $options = array_values(array_filter($options, fn (string $v): bool => $v !== ''));

        if ($options === []) {
            return '';
        }

        $index = abs(crc32($seed.'|'.$key)) % count($options);

        return $options[$index];
    }
}