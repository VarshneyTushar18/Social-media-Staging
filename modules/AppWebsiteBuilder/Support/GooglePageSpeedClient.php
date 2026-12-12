<?php

namespace Modules\AppWebsiteBuilder\Support;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Modules\AdminSettings\Support\OptionStore;
use Throwable;

final class GooglePageSpeedClient
{
    public function __construct(
        protected OptionStore $options,
        protected WebsiteExternalPageSnapshot $snapshots,
    ) {}

    public function isConfigured(): bool
    {
        return $this->apiKey() !== '';
    }

    /**
     * @return array<string, mixed>|null
     */
    public function fetchMetrics(string $url): ?array
    {
        $report = $this->fetchReport($url, 'mobile');

        if ($report === null) {
            return null;
        }

        return [
            'strategy' => 'mobile',
            'performance_score' => $report['categories']['performance'] ?? null,
            'fcp' => $report['vitals']['fcp'] ?? null,
            'lcp' => $report['vitals']['lcp'] ?? null,
        ];
    }

    /**
     * @return array{
     *     url: string,
     *     strategy: string,
     *     fetched_at: string,
     *     categories: array<string, int|null>,
     *     vitals: array<string, string|null>,
     *     opportunities: list<array{title: string, display: string|null, description: string|null}>,
     *     psi_web_url: string,
     * }|null
     */
    public function fetchReport(string $url, string $strategy = 'mobile'): ?array
    {
        $key = $this->apiKey();
        if ($key === '') {
            return null;
        }

        $normalized = $this->snapshots->assertSafePublicUrl($url);
        $strategy = $strategy === 'desktop' ? 'desktop' : 'mobile';

        $response = Http::timeout(50)->get($this->endpoint($normalized, $strategy, $key));

        if (! $response->successful()) {
            return null;
        }

        $json = $response->json();

        return is_array($json) ? $this->mapReport($json, $normalized, $strategy) : null;
    }

    /**
     * @return array{mobile: array<string, mixed>|null, desktop: array<string, mixed>|null}
     */
    public function fetchMobileAndDesktopReports(string $url): array
    {
        $key = $this->apiKey();
        if ($key === '') {
            return ['mobile' => null, 'desktop' => null];
        }

        $normalized = $this->snapshots->assertSafePublicUrl($url);

        $responses = Http::pool(fn ($pool) => [
            $pool->as('mobile')->timeout(50)->get($this->endpoint($normalized, 'mobile', $key)),
            $pool->as('desktop')->timeout(50)->get($this->endpoint($normalized, 'desktop', $key)),
        ]);

        $out = ['mobile' => null, 'desktop' => null];

        foreach (['mobile', 'desktop'] as $strategy) {
            $response = $responses[$strategy] ?? null;
            if (! $response instanceof Response || ! $response->successful()) {
                continue;
            }

            $json = $response->json();
            if (is_array($json)) {
                $out[$strategy] = $this->mapReport($json, $normalized, $strategy);
            }
        }

        return $out;
    }

    protected function endpoint(string $normalized, string $strategy, string $key): string
    {
        // PSI expects repeated `category=` query keys; a PHP array becomes category[0]=… and only Performance runs.
        $query = http_build_query([
            'url' => $normalized,
            'key' => $key,
            'strategy' => $strategy,
        ], '', '&', PHP_QUERY_RFC3986);
        foreach (['performance', 'accessibility', 'best-practices', 'seo'] as $category) {
            $query .= '&category='.rawurlencode($category);
        }

        return 'https://www.googleapis.com/pagespeedonline/v5/runPagespeed?'.$query;
    }

    /**
     * @param  array<string, mixed>  $json
     * @return array<string, mixed>
     */
    protected function mapReport(array $json, string $normalized, string $strategy): array
    {
        return [
            'url' => (string) (data_get($json, 'lighthouseResult.finalUrl') ?? $normalized),
            'strategy' => $strategy,
            'fetched_at' => now()->toIso8601String(),
            'categories' => [
                'performance' => $this->categoryScore($json, 'performance'),
                'accessibility' => $this->categoryScore($json, 'accessibility'),
                'best-practices' => $this->categoryScore($json, 'best-practices'),
                'seo' => $this->categoryScore($json, 'seo'),
            ],
            'vitals' => [
                'fcp' => $this->auditDisplayValue($json, 'first-contentful-paint'),
                'lcp' => $this->auditDisplayValue($json, 'largest-contentful-paint'),
                'tbt' => $this->auditDisplayValue($json, 'total-blocking-time'),
                'cls' => $this->auditDisplayValue($json, 'cumulative-layout-shift'),
                'speed_index' => $this->auditDisplayValue($json, 'speed-index'),
                'tti' => $this->auditDisplayValue($json, 'interactive'),
            ],
            'opportunities' => $this->extractOpportunities($json),
            'psi_web_url' => 'https://pagespeed.web.dev/analysis?url='.rawurlencode($normalized).'&form_factor='.($strategy === 'desktop' ? 'desktop' : 'mobile'),
        ];
    }

    /**
     * @param  array<string, mixed>  $json
     */
    protected function categoryScore(array $json, string $key): ?int
    {
        $categories = data_get($json, 'lighthouseResult.categories');

        if (! is_array($categories)) {
            return null;
        }

        $raw = $categories[$key]['score'] ?? null;

        if (! is_numeric($raw)) {
            return null;
        }

        return max(0, min(100, (int) round((float) $raw * 100)));
    }

    /**
     * @param  array<string, mixed>  $json
     */
    protected function auditDisplayValue(array $json, string $auditId): ?string
    {
        $audits = data_get($json, 'lighthouseResult.audits');

        if (! is_array($audits) || ! isset($audits[$auditId]['displayValue'])) {
            return null;
        }

        $value = trim((string) $audits[$auditId]['displayValue']);

        return $value !== '' ? $value : null;
    }

    /**
     * @param  array<string, mixed>  $json
     * @return list<array{title: string, display: string|null, description: string|null}>
     */
    protected function extractOpportunities(array $json): array
    {
        $audits = data_get($json, 'lighthouseResult.audits');

        if (! is_array($audits)) {
            return [];
        }

        $items = [];

        foreach ($audits as $audit) {
            if (! is_array($audit)) {
                continue;
            }

            $score = $audit['score'] ?? null;
            if ($score === null || (is_numeric($score) && (float) $score >= 0.9)) {
                continue;
            }

            $details = $audit['details'] ?? null;
            if (! is_array($details) || ($details['type'] ?? '') !== 'opportunity') {
                continue;
            }

            $title = trim((string) ($audit['title'] ?? ''));
            if ($title === '') {
                continue;
            }

            $items[] = [
                'title' => $title,
                'display' => isset($audit['displayValue']) ? (string) $audit['displayValue'] : null,
                'description' => isset($audit['description']) ? (string) $audit['description'] : null,
            ];

            if (count($items) >= 8) {
                break;
            }
        }

        return $items;
    }

    protected function apiKey(): string
    {
        $raw = (string) $this->options->get('seo_google_pagespeed_api_key', '');
        if ($raw === '') {
            return '';
        }

        try {
            return trim(Crypt::decryptString($raw));
        } catch (Throwable) {
            return trim($raw);
        }
    }
}