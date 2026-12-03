<?php

namespace Modules\AppWebsiteBuilder\Support;

/**
 * Stored content language for phase-4 prompt sites (not auto-detected).
 */
final class WebsiteContentLanguage
{
    /** @var list<string> */
    public const ALLOWED = [
        'en', 'es', 'fr', 'de', 'pt', 'it', 'nl', 'ar', 'hi', 'pa', 'ur', 'tr', 'id', 'ja', 'ko', 'zh',
    ];

    /** @var list<string> */
    private const RTL = ['ar', 'ur'];

    public static function sanitize(?string $code): string
    {
        $code = strtolower(trim(substr((string) $code, 0, 2)));

        return in_array($code, self::ALLOWED, true) ? $code : '';
    }

    public static function resolve(?string $fromAi): string
    {
        $sanitized = self::sanitize($fromAi);
        if ($sanitized !== '') {
            return $sanitized;
        }

        $locale = strtolower(trim((string) app()->getLocale()));
        $fromApp = self::sanitize(substr($locale, 0, 2));

        return $fromApp !== '' ? $fromApp : 'en';
    }

    public static function htmlLang(string $code): string
    {
        $code = self::sanitize($code);

        return $code !== '' ? $code : 'en';
    }

    public static function htmlDirection(string $code): string
    {
        $code = self::sanitize($code);

        return in_array($code, self::RTL, true) ? 'rtl' : 'ltr';
    }

    public static function languagePromptRule(): string
    {
        return 'Write all visible text in the same language as the owner brief. If unclear, use English. Keep JSON keys in English.';
    }

    public static function phase5EnglishOnlyPromptRule(): string
    {
        return 'Write all visible text in English, even if the owner brief is written in another language. Keep JSON keys in English.';
    }

    public static function phase5MultilingualPromptRule(): string
    {
        $allowed = self::configuredAllowed();

        return 'Write all visible text in the same language as the owner brief when that language is one of: '
            .implode(', ', $allowed)
            .'. Otherwise use English. Keep JSON keys in English.';
    }

    /**
     * @return list<string>
     */
    public static function configuredAllowed(): array
    {
        $raw = (string) config('website_builder.content_languages', 'en');
        $parts = preg_split('/\s*,\s*/', trim($raw)) ?: [];
        $allowed = [];

        foreach ($parts as $part) {
            $code = self::sanitize($part);
            if ($code !== '' && ! in_array($code, $allowed, true)) {
                $allowed[] = $code;
            }
        }

        return $allowed !== [] ? $allowed : ['en'];
    }

    public static function isConfiguredEnglishOnly(): bool
    {
        $allowed = self::configuredAllowed();

        return count($allowed) === 1 && $allowed[0] === 'en';
    }

    public static function resolveForPhase5(?string $fromAi): string
    {
        if (self::isConfiguredEnglishOnly()) {
            return 'en';
        }

        $allowed = self::configuredAllowed();
        $sanitized = self::sanitize($fromAi);

        if ($sanitized !== '' && in_array($sanitized, $allowed, true)) {
            return $sanitized;
        }

        if (in_array('en', $allowed, true)) {
            return 'en';
        }

        return $allowed[0];
    }
}