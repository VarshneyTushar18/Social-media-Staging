<?php

namespace Modules\AppWebsiteBuilder\Support;

class WebsiteLandingHeaderCopy
{
    public const MAX_SITE_NAME_CHARS = 24;

    public const MAX_SITE_NAME_WORDS = 3;

    public const MAX_SITE_NAME_WORDS_LONG = 2;

    public const MAX_NAV_CTA = 22;

    public const MAX_HERO_CTA = 40;

    public static function shortLabel(string $text, int $maxChars): string
    {
        $text = preg_replace('/\s+/u', ' ', trim($text)) ?? '';

        if ($text === '' || mb_strlen($text) <= $maxChars) {
            return $text;
        }

        $truncated = mb_substr($text, 0, $maxChars);
        $lastSpace = mb_strrpos($truncated, ' ');

        if ($lastSpace !== false && $lastSpace > (int) ($maxChars * 0.45)) {
            $truncated = mb_substr($truncated, 0, $lastSpace);
        }

        return rtrim($truncated, ".,;:-–—");
    }

    /**
     * Short brand for header/logo — whole words only, never an ellipsis.
     */
    public static function shortSiteName(string $name): string
    {
        $name = preg_replace('/\s+/u', ' ', trim($name)) ?? '';

        if ($name === '') {
            return __('Business');
        }

        $words = preg_split('/\s+/u', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($words === []) {
            return __('Business');
        }

        $wordCap = count($words) > 3
            ? self::MAX_SITE_NAME_WORDS_LONG
            : self::MAX_SITE_NAME_WORDS;

        $picked = [];
        foreach ($words as $word) {
            if (count($picked) >= $wordCap) {
                break;
            }

            $candidate = $picked === [] ? $word : implode(' ', $picked).' '.$word;

            if (mb_strlen($candidate) > self::MAX_SITE_NAME_CHARS) {
                break;
            }

            $picked[] = $word;
        }

        if ($picked === []) {
            return self::shortLabel($words[0], self::MAX_SITE_NAME_CHARS);
        }

        return implode(' ', $picked);
    }

    public static function shortNavCta(string $cta): string
    {
        $cta = trim($cta);

        if ($cta === '') {
            return __('Contact');
        }

        $words = preg_split('/\s+/u', $cta, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if (count($words) > 3 || mb_strlen($cta) > self::MAX_NAV_CTA) {
            $cta = implode(' ', array_slice($words, 0, 2));
        }

        $cta = self::shortLabel($cta, self::MAX_NAV_CTA);

        return $cta !== '' ? $cta : __('Contact');
    }

    public static function shortHeroCta(string $cta): string
    {
        $cta = self::shortLabel($cta, self::MAX_HERO_CTA);

        return $cta !== '' ? $cta : __('Get started');
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    public static function normalizeContent(array $content): array
    {
        $content['site_name'] = self::shortSiteName((string) ($content['site_name'] ?? ''));

        $heroCta = '';
        $sections = is_array($content['sections'] ?? null) ? $content['sections'] : [];

        foreach ($sections as $index => $section) {
            if (! is_array($section) || strtolower((string) ($section['type'] ?? '')) !== 'hero') {
                continue;
            }

            $heroCta = (string) ($section['cta_text'] ?? '');
            $section['cta_text'] = self::shortHeroCta($heroCta);
            $sections[$index] = $section;
            $heroCta = $section['cta_text'];

            break;
        }

        $content['sections'] = $sections;

        $existingNavCta = trim((string) ($content['nav_cta_text'] ?? ''));

        if ($existingNavCta !== '') {
            $content['nav_cta_text'] = self::shortNavCta($existingNavCta);
        } else {
            $content['nav_cta_text'] = self::shortNavCta($heroCta);
        }

        return $content;
    }
}