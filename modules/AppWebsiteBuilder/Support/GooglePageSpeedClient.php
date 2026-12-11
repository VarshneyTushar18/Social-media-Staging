<?php

namespace Modules\AppWebsiteBuilder\Support;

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

        $response = Http::timeout(45)->get('https://www.googleapis.com/pagespeedonline/v5/runPagespeed', [
            'url' => $normalized,
            'key' => $key,
            'strategy' => $strategy,
            'category' => ['performance', 'accessibility', 'best-practices', 'seo'],
        ]);

        if (! $response->successful()) {
            return null;
        }

        $json = $response->json();
        if (! is_array($json)) {
            return null;
        }

        $categories = [
            'performance' => $this->categoryScore($json, 'performance'),
            'accessibility' => $this->categoryScore($json, 'accessibility'),
            'best-practices' => $this->categoryScore($json, 'best-practices'),
            'seo' => $this->categoryScore($json, 'seo'),
        ];

        return [
            'url' => (string) (data_get($json, 'lighthouseResult.finalUrl') ?? $normalized),
            'strategy' => $strategy,
            'fetched_at' => now()->toIso8601String(),
            'categories' => $categories,
            'vitals' => [
                'fcp' => data_get($json, 'lighthouseResult.audits.first-contentful-paint.displayValue'),
                'lcp' => data_get($json, 'lighthouseResult.audits.largest-contentful-paint.displayValue'),
                'tbt' => data_get($json, 'lighthouseResult.audits.total-blocking-time.displayValue'),
                'cls' => data_get($json, 'lighthouseResult.audits.cumulative-layout-shift.displayValue'),
                'speed_index' => data_get($json, 'lighthouseResult.audits.speed-index.displayValue'),
                'tti' => data_get($json, 'lighthouseResult.audits.interactive.displayValue'),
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
        $raw = data_get($json, "lighthouseResult.categories.{$key}.score");

        if (! is_numeric($raw)) {
            return null;
        }

        return max(0, min(100, (int) round((float) $raw * 100)));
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