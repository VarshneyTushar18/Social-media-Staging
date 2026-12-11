<?php

namespace Modules\AppSEO\Support;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Cached public fetch data only (HTML snapshot excerpt, PSI, CrUX) — never builder JSON or Search Console.
 */
final class SeoPublicAuditCache
{
    public static function get(string $normalizedUrl): ?array
    {
        if (! Schema::hasTable('seo_audit_url_cache')) {
            return null;
        }

        $hash = self::hash($normalizedUrl);
        $row = \DB::table('seo_audit_url_cache')
            ->where('url_hash', $hash)
            ->where('expires_at', '>', now())
            ->first();

        if ($row === null) {
            return null;
        }

        $payload = json_decode((string) $row->public_payload, true);

        return is_array($payload) ? $payload : null;
    }

    public static function put(string $normalizedUrl, array $publicPayload, int $ttlSeconds = 86400): void
    {
        if (! Schema::hasTable('seo_audit_url_cache')) {
            return;
        }

        $hash = self::hash($normalizedUrl);
        $allowed = array_intersect_key($publicPayload, array_flip(['snapshot', 'pagespeed', 'crux']));
        $encoded = json_encode($allowed, JSON_UNESCAPED_UNICODE);
        if (! is_string($encoded)) {
            return;
        }

        \DB::table('seo_audit_url_cache')->updateOrInsert(
            ['url_hash' => $hash],
            [
                'normalized_url' => Str::limit($normalizedUrl, 2048, ''),
                'public_payload' => $encoded,
                'expires_at' => now()->addSeconds(max(60, $ttlSeconds)),
                'created_at' => now(),
            ],
        );
    }

    public static function hash(string $url): string
    {
        return hash('sha256', strtolower(rtrim(trim($url), '/')));
    }
}