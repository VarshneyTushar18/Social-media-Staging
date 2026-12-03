<?php

namespace Modules\AppWebsiteBuilder\Support;

/**
 * Fixed heading/body font pairs for design_version = 2 prompt sites.
 */
final class WebsiteFontPairs
{
    public const DEFAULT_PAIR = 'inter';

    /**
     * @return list<string>
     */
    public static function allowedIds(): array
    {
        return array_keys(self::catalog());
    }

    /**
     * @return array<string, array{
     *   heading_google: string,
     *   body_google: string,
     *   heading_weights: string,
     *   body_weights: string,
     *   heading_stack: string,
     *   body_stack: string,
     * }>
     */
    public static function catalog(): array
    {
        return [
            'inter' => [
                'heading_google' => 'Inter',
                'body_google' => 'Inter',
                'heading_weights' => '500;600;700;800',
                'body_weights' => '400;500;600',
                'heading_stack' => "'Inter', system-ui, sans-serif",
                'body_stack' => "'Inter', system-ui, sans-serif",
            ],
            'editorial' => [
                'heading_google' => 'Playfair Display',
                'body_google' => 'Source Sans 3',
                'heading_weights' => '500;600;700',
                'body_weights' => '400;500;600',
                'heading_stack' => "'Playfair Display', Georgia, 'Times New Roman', serif",
                'body_stack' => "'Source Sans 3', system-ui, sans-serif",
            ],
            'friendly' => [
                'heading_google' => 'Poppins',
                'body_google' => 'Nunito Sans',
                'heading_weights' => '500;600;700;800',
                'body_weights' => '400;500;600',
                'heading_stack' => "'Poppins', system-ui, sans-serif",
                'body_stack' => "'Nunito Sans', system-ui, sans-serif",
            ],
            'tech' => [
                'heading_google' => 'Space Grotesk',
                'body_google' => 'Inter',
                'heading_weights' => '500;600;700',
                'body_weights' => '400;500;600',
                'heading_stack' => "'Space Grotesk', system-ui, sans-serif",
                'body_stack' => "'Inter', system-ui, sans-serif",
            ],
            'elegant' => [
                'heading_google' => 'DM Serif Display',
                'body_google' => 'DM Sans',
                'heading_weights' => '400',
                'body_weights' => '400;500;600',
                'heading_stack' => "'DM Serif Display', Georgia, serif",
                'body_stack' => "'DM Sans', system-ui, sans-serif",
            ],
            'bold' => [
                'heading_google' => 'Manrope',
                'body_google' => 'Inter',
                'heading_weights' => '600;700;800',
                'body_weights' => '400;500;600',
                'heading_stack' => "'Manrope', system-ui, sans-serif",
                'body_stack' => "'Inter', system-ui, sans-serif",
            ],
        ];
    }

  /**
     * @var array<string, string>
     */
    private const SKIN_DEFAULTS = [
        'corporate' => 'inter',
        'marketplace' => 'friendly',
        'saas' => 'tech',
        'glass' => 'tech',
        'luxury' => 'elegant',
        'studio' => 'editorial',
        'pulse' => 'bold',
        'modern' => 'inter',
    ];

    public static function sanitizeId(string $id): string
    {
        $id = strtolower(trim($id));

        return in_array($id, self::allowedIds(), true) ? $id : '';
    }

    public static function defaultForSkin(string $skin): string
    {
        $skin = preg_replace('/[^a-z0-9-]/', '', strtolower(trim($skin))) ?? '';

        return self::sanitizeId(self::SKIN_DEFAULTS[$skin] ?? self::DEFAULT_PAIR) ?: self::DEFAULT_PAIR;
    }

    /**
     * @param  array<string, mixed>  $theme
     * @return array<string, mixed>
     */
    public static function applyToTheme(array $theme, string $skin): array
    {
        $fromAi = self::sanitizeId((string) ($theme['font_pair'] ?? ''));

        $theme['font_pair'] = $fromAi !== '' ? $fromAi : self::defaultForSkin($skin);

        return $theme;
    }

    public static function googleFontsUrl(string $pairId): string
    {
        $pairId = self::sanitizeId($pairId) ?: self::DEFAULT_PAIR;
        $pair = self::catalog()[$pairId];

        $families = [];

        $headingKey = str_replace(' ', '+', $pair['heading_google']).':wght@'.str_replace(';', ';', $pair['heading_weights']);
        $families[$pair['heading_google']] = 'family='.$headingKey;

        if ($pair['body_google'] !== $pair['heading_google']) {
            $bodyKey = str_replace(' ', '+', $pair['body_google']).':wght@'.str_replace(';', ';', $pair['body_weights']);
            $families[$pair['body_google']] = 'family='.$bodyKey;
        }

        $query = implode('&', array_values($families));

        return 'https://fonts.googleapis.com/css2?'.$query.'&display=swap';
    }

    /**
     * @return array{font_heading: string, font_body: string}
     */
    public static function stacksForPair(string $pairId): array
    {
        $pairId = self::sanitizeId($pairId) ?: self::DEFAULT_PAIR;
        $pair = self::catalog()[$pairId];

        return [
            'font_heading' => $pair['heading_stack'],
            'font_body' => $pair['body_stack'],
        ];
    }
}