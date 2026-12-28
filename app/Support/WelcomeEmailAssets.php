<?php

namespace App\Support;

final class WelcomeEmailAssets
{
    public const DIRECTORY = 'img/emails/welcome-new-user';

    /**
     * Hosted HTTPS URLs only (no MIME embed). Embedded images make Gmail show attachment chips in the inbox.
     */
    public static function imageSrc(string $filename): ?string
    {
        $filename = ltrim($filename, '/');
        if ($filename === '' || ! is_file(public_path(self::DIRECTORY.'/'.$filename))) {
            return null;
        }

        $base = self::publicBaseUrl();
        if ($base === '') {
            return null;
        }

        return $base.'/'.self::DIRECTORY.'/'.$filename;
    }

    public static function publicBaseUrl(): string
    {
        foreach (self::baseUrlCandidates() as $candidate) {
            $candidate = rtrim($candidate, '/');
            if ($candidate !== '' && ! self::isLocalUrl($candidate)) {
                return $candidate;
            }
        }

        return rtrim((string) config('app.url'), '/');
    }

    /**
     * @return list<string>
     */
    protected static function baseUrlCandidates(): array
    {
        return array_values(array_filter([
            (string) config('mail.welcome_asset_base_url'),
            (string) config('app.asset_url'),
            (string) config('app.url'),
        ], static fn (string $value): bool => trim($value) !== ''));
    }

    protected static function isLocalUrl(string $url): bool
    {
        return preg_match('#(^|//)(localhost|127\.0\.0\.1|\[::1\])(:\d+)?(/|$)#i', $url) === 1;
    }
}