<?php

namespace Modules\AppWebsiteBuilder\Support;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Modules\AdminSettings\Support\OptionStore;
use Throwable;

final class GooglePageSpeedClient
{
    public function __construct(protected OptionStore $options) {}

    /**
     * @return array<string, mixed>|null
     */
    public function fetchMetrics(string $url): ?array
    {
        $key = $this->apiKey();
        if ($key === '') {
            return null;
        }

        $response = Http::timeout(25)->get('https://www.googleapis.com/pagespeedonline/v5/runPagespeed', [
            'url' => $url,
            'key' => $key,
            'strategy' => 'mobile',
            'category' => 'performance',
        ]);

        if (! $response->successful()) {
            return null;
        }

        $json = $response->json();

        return [
            'strategy' => 'mobile',
            'performance_score' => data_get($json, 'lighthouseResult.categories.performance.score'),
            'fcp' => data_get($json, 'lighthouseResult.audits.first-contentful-paint.displayValue'),
            'lcp' => data_get($json, 'lighthouseResult.audits.largest-contentful-paint.displayValue'),
        ];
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