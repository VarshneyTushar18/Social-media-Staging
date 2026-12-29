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
        $path = self::imagePath($filename);
        if ($path === null) {
            return null;
        }

        $base = self::publicBaseUrl();
        if ($base === '') {
            return null;
        }

        return $base.'/'.self::DIRECTORY.'/'.$filename;
    }

    public static function imagePath(string $filename): ?string
    {
        $filename = ltrim($filename, '/');
        if ($filename === '') {
            return null;
        }

        $path = public_path(self::DIRECTORY.'/'.$filename);

        return is_file($path) ? $path : null;
    }

    /**
     * Public HTTPS URL in production; MIME embed on local APP_URL so images render in dev mail previews.
     */
    public static function imageSrcForMail(string $filename, ?object $message = null): ?string
    {
        $filename = ltrim($filename, '/');
        $path = self::imagePath($filename);
        if ($path === null) {
            return null;
        }

        $https = self::publicHttpsBaseUrl();
        if ($https !== '') {
            return $https.'/'.self::DIRECTORY.'/'.$filename;
        }

        if ($message !== null && method_exists($message, 'embed')) {
            return $message->embed($path);
        }

        $base = rtrim((string) config('app.url'), '/');

        return $base !== '' ? $base.'/'.self::DIRECTORY.'/'.$filename : null;
    }

    /**
     * Tech2Globe header logo (includes tagline) for transactional emails.
     */
    public static function brandLogoSrcForMail(?object $message = null): ?string
    {
        foreach (['img/live-brand/brand-light.png', 'img/logo-brand-light.png'] as $relative) {
            $path = public_path($relative);
            if (! is_file($path)) {
                continue;
            }

            $https = self::publicHttpsBaseUrl();
            if ($https !== '') {
                return $https.'/'.ltrim($relative, '/');
            }

            if ($message !== null && method_exists($message, 'embed')) {
                return $message->embed($path);
            }

            $base = rtrim((string) config('app.url'), '/');

            return $base !== '' ? $base.'/'.ltrim($relative, '/') : null;
        }

        return null;
    }

    public static function publicHttpsBaseUrl(): string
    {
        foreach (self::baseUrlCandidates() as $candidate) {
            $candidate = rtrim($candidate, '/');
            if ($candidate !== '' && ! self::isLocalUrl($candidate)) {
                return $candidate;
            }
        }

        return '';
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