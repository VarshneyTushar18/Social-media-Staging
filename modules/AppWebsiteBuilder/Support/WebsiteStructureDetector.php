<?php

namespace Modules\AppWebsiteBuilder\Support;

use Illuminate\Support\Facades\Http;
use Modules\AdminSettings\Support\OptionStore;
use RuntimeException;
use Throwable;

class WebsiteStructureDetector
{
    /** @var array{prompt_tokens: int, completion_tokens: int, total_tokens: int, estimated_cost: float} */
    protected array $chatUsageAccumulator = [];

    public function __construct(
        protected OptionStore $options,
    ) {}

    /**
     * Detect pages and sections from the wizard site name and owner brief (OpenAI JSON only — no content/images).
     *
     * @return array{pages: list<array<string, mixed>>}
     */
    public function detect(string $siteName, string $userPrompt): array
    {
        if ((string) $this->options->get('ai_content_status', '1') !== '1') {
            throw new RuntimeException(__('AI content generation is disabled. Enable Content under Admin → AI Settings.'));
        }

        $provider = (string) $this->options->get('ai_content_provider', 'openai');
        $model = (string) $this->options->get('ai_content_model', 'gpt-4o-mini');
        $siteName = trim($siteName);
        $userPrompt = trim($userPrompt);

        if ($userPrompt === '') {
            throw new RuntimeException(__('A business description is required to detect pages and sections.'));
        }

        $startedAt = microtime(true);
        $this->resetChatUsageTracking();

        try {
            $decoded = match ($provider) {
                'openai' => $this->requestStructureJson($model, $siteName, $userPrompt),
                default => throw new RuntimeException(__('Website structure detection currently supports OpenAI as the content provider.')),
            };

            $plan = WebsiteStructurePlan::normalizeFromAiPayload($decoded);
            $plan['site_name'] = $siteName;
            $plan['detected_at'] = now()->toIso8601String();

            if (function_exists('log_ai_usage')) {
                log_ai_usage(array_merge([
                    'provider' => $provider,
                    'capability' => 'content',
                    'model' => $model,
                    'feature' => 'website-builder.structure-detect',
                    'status' => 'success',
                    'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                    'metadata' => [
                        'site_name' => $siteName,
                        'prompt_chars' => strlen($userPrompt),
                        'page_count' => count($plan['pages'] ?? []),
                    ],
                ], $this->pullChatUsageMetrics()));
            }

            return $plan;
        } catch (Throwable $exception) {
            if (function_exists('log_ai_usage')) {
                log_ai_usage([
                    'provider' => $provider,
                    'capability' => 'content',
                    'model' => $model,
                    'feature' => 'website-builder.structure-detect',
                    'status' => 'error',
                    'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                    'error_message' => $exception->getMessage(),
                    'metadata' => [
                        'site_name' => $siteName,
                    ],
                ]);
            }

            throw $exception;
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function requestStructureJson(string $model, string $siteName, string $userPrompt): array
    {
        $apiKey = trim((string) $this->options->get('ai_openai_api_key', ''));
        $baseUrl = rtrim((string) $this->options->get('ai_openai_url', 'https://api.openai.com/v1'), '/');

        if ($apiKey === '') {
            throw new RuntimeException(__('OpenAI API key is missing. Add it under Settings → AI Settings in the admin panel.'));
        }

        $verify = is_file(storage_path('ssl/cacert.pem'))
            ? (realpath(storage_path('ssl/cacert.pem')) ?: storage_path('ssl/cacert.pem'))
            : true;

        $userMessage = $this->buildDetectionPrompt($siteName, $userPrompt);

        $response = Http::timeout(90)
            ->withOptions(['verify' => $verify])
            ->withToken($apiKey)
            ->acceptJson()
            ->post($baseUrl.'/chat/completions', [
                'model' => $model,
                'temperature' => 0.35,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'You are a website information architect for a landing-page builder. Return valid JSON only. No markdown.',
                    ],
                    [
                        'role' => 'user',
                        'content' => $userMessage,
                    ],
                ],
            ]);

        if (! $response->successful()) {
            $message = (string) data_get($response->json(), 'error.message', $response->body());

            throw new RuntimeException($message !== '' ? $message : __('OpenAI request failed.'));
        }

        $body = (array) $response->json();
        $this->recordOpenAiChatUsage($body, $model);

        $content = (string) data_get($body, 'choices.0.message.content', '');
        $decoded = json_decode($content, true);

        if (! is_array($decoded)) {
            throw new RuntimeException(__('AI returned an invalid structure. Try again.'));
        }

        return $decoded;
    }

    protected function buildDetectionPrompt(string $siteName, string $userPrompt): string
    {
        $catalog = collect(WebsiteStructurePlan::SECTION_TYPES_BY_PAGE)
            ->map(fn (array $types, string $page): string => $page.': '.implode(', ', $types))
            ->implode("\n");

        return implode("\n", array_filter([
            'Analyze the site name and owner brief. Detect suitable website PAGES and SECTIONS.',
            'Do not write marketing copy, headlines, or image prompts. Only plan structure.',
            '',
            'RULES FOR USER INPUT:',
            '- If the brief lists pages and sections (with or without colons), preserve every user-named page and section. Mark them source "user_requested".',
            '- If only pages are listed, preserve those pages and suggest appropriate sections per page (source "ai_suggested" for sections).',
            '- If only sections are listed without pages, infer the best pages and place each section (user-named sections → "user_requested").',
            '- If neither pages nor sections are listed, infer both from the business description.',
            '',
            'CANONICAL PAGE SLUGS (use exactly these slug values): home, about, services, blog, contact.',
            'Map user labels to slugs: Products/Shop/Catalog → services; About Us/Our Story page → about; Contact Us → contact.',
            'Always include slug "home". Avoid duplicate slugs. Do not add irrelevant pages.',
            '',
            'SECTION COUNTS (body sections only — navbar and footer are sitewide, not listed here):',
            '- Include at least one section per page. Use as many sections as the brief needs — do not pad to a fixed count.',
            '- slug home: normally include hero plus other blocks the business needs (e.g. about, services, highlights, faq, contact) when relevant.',
            '- Other pages: pick a focused set (often 2–5 sections) suited to that page purpose.',
            '',
            'SECTION TYPES: pick "type" from the allowed list for that page only:',
            $catalog,
            '',
            'Map user section labels to types, e.g. Hero Banner→hero, Testimonials→highlights, Featured Products→services, Our Story→about or mission_vision, Mission and Vision→mission_vision.',
            'Do not force the same sections on every site — tailor to industry and brief.',
            '',
            $siteName !== '' ? 'Site name: '.$siteName : null,
            'OWNER BRIEF:',
            $userPrompt,
            '',
            'Return JSON: {"pages":[{"name":"...","slug":"home","description":"...","sections":[{"name":"...","type":"hero","description":"...","order":1,"source":"user_requested|ai_suggested"}]}]}',
        ]));
    }

    protected function resetChatUsageTracking(): void
    {
        $this->chatUsageAccumulator = function_exists('ai_usage_empty')
            ? ai_usage_empty()
            : ['prompt_tokens' => 0, 'completion_tokens' => 0, 'total_tokens' => 0, 'estimated_cost' => 0.0];
    }

    /**
     * @return array{prompt_tokens: int, completion_tokens: int, total_tokens: int, estimated_cost: float}
     */
    protected function pullChatUsageMetrics(): array
    {
        $metrics = $this->chatUsageAccumulator;
        $this->resetChatUsageTracking();

        return $metrics;
    }

    protected function recordOpenAiChatUsage(array $body, string $model): void
    {
        if (! function_exists('ai_usage_from_openai_chat') || ! function_exists('ai_usage_merge')) {
            return;
        }

        $this->chatUsageAccumulator = ai_usage_merge(
            $this->chatUsageAccumulator,
            ai_usage_from_openai_chat($body, $model),
        );
    }
}