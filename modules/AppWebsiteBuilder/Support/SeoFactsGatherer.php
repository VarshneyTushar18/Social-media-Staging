<?php

namespace Modules\AppWebsiteBuilder\Support;

use Modules\AppSEO\Support\SeoPublicAuditCache;
use Modules\AppWebsiteBuilder\Models\WebsiteSite;
use Throwable;

final class SeoFactsGatherer
{
    public function __construct(
        protected WebsiteExternalPageSnapshot $snapshots,
        protected WebsiteTechnicalAudit $technicalAudit,
        protected GooglePageSpeedClient $pageSpeed,
    ) {}

    /**
     * @return array{facts: array<string, mixed>, snapshot: ?array, technical: array<string, mixed>, from_cache: bool}
     */
    public function gather(string $url, ?WebsiteSite $builderSite, ?array $builderSummary, bool $allowCache = true): array
    {
        $normalized = $this->snapshots->assertSafePublicUrl($url);
        $fromCache = false;
        $publicCached = $allowCache ? SeoPublicAuditCache::get($normalized) : null;

        $snapshot = null;
        if (is_array($publicCached['snapshot'] ?? null)) {
            $snapshot = $publicCached['snapshot'];
            $fromCache = true;
        } else {
            try {
                $snapshot = $this->snapshots->fetch($normalized);
            } catch (Throwable) {
                $snapshot = null;
            }
        }

        $technical = $snapshot !== null
            ? $this->technicalAudit->auditLivePage($snapshot, $builderSummary)
            : $this->technicalAudit->auditBuilderContent($builderSummary ?? []);

        $pagespeed = $publicCached['pagespeed'] ?? null;
        $crux = $publicCached['crux'] ?? null;
        if (! $fromCache) {
            $pagespeed = $this->pageSpeed->fetchMetrics($normalized);
            $publicPayload = array_filter([
                'snapshot' => $snapshot,
                'pagespeed' => $pagespeed,
                'crux' => $crux,
            ]);
            if ($publicPayload !== []) {
                SeoPublicAuditCache::put($normalized, $publicPayload);
            }
        }

        if (is_array($technical['metrics'] ?? null)) {
            $technical['metrics']['pagespeed'] = $pagespeed;
            $technical['metrics']['crux'] = $crux;
        }

        $facts = [
            'url' => $normalized,
            'fetched_at' => now()->toIso8601String(),
            'source' => $builderSite ? 'builder' : 'external',
            'search_console' => ['connected' => false],
            'tags' => [
                'title' => (string) ($snapshot['title'] ?? ''),
                'meta_description' => (string) ($snapshot['meta_description'] ?? ''),
                'h1' => (string) ($snapshot['h1'] ?? ''),
                'https' => (bool) ($snapshot['https'] ?? false),
            ],
            'builder_site_id' => $builderSite?->id,
        ];

        return [
            'facts' => $facts,
            'snapshot' => $snapshot,
            'technical' => $technical,
            'from_cache' => $fromCache,
        ];
    }
}