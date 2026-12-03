<?php

namespace Modules\AppWebsiteBuilder\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\AdminSettings\Support\OptionStore;
use RuntimeException;
use Throwable;

class WebsitePromptSuggester
{
    /** @var array<string, mixed> */
    protected array $lastOpenAiUsageMetrics = [];

    public function __construct(
        protected OptionStore $options,
    ) {}

    public function suggest(string $seed, string $projectName = ''): string
    {
        if ((string) $this->options->get('ai_content_status', '1') !== '1') {
            throw new RuntimeException(__('AI content generation is disabled. Ask your administrator to enable Content under AI Settings.'));
        }

        $provider = (string) $this->options->get('ai_content_provider', 'openai');
        $model = (string) $this->options->get('ai_content_model', 'gpt-4o-mini');
        $seed = trim($seed);
        $projectName = trim($projectName);

        if ($seed === '' && $projectName === '') {
            throw new RuntimeException(__('Enter a few words about your business, or set your project name, before generating a prompt.'));
        }

        $startedAt = microtime(true);
        $this->lastOpenAiUsageMetrics = [];

        try {
            $text = match ($provider) {
                'openai' => $this->suggestWithOpenAi($model, $seed, $projectName),
                default => throw new RuntimeException(__('Website prompt suggestions currently support OpenAI as the content provider. Set AI Settings → content provider to OpenAI.')),
            };

            if (function_exists('log_ai_usage')) {
                log_ai_usage(array_merge([
                    'provider' => $provider,
                    'capability' => 'content',
                    'model' => $model,
                    'feature' => 'website-builder.prompt-suggest',
                    'status' => 'success',
                    'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                ], $this->lastOpenAiUsageMetrics));
            }

            return $text;
        } catch (Throwable $exception) {
            if (function_exists('log_ai_usage')) {
                log_ai_usage([
                    'provider' => $provider,
                    'capability' => 'content',
                    'model' => $model,
                    'feature' => 'website-builder.prompt-suggest',
                    'status' => 'error',
                    'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                    'error_message' => $exception->getMessage(),
                ]);
            }

            throw $exception;
        }
    }

    public function suggestLogo(string $seed, string $siteName = ''): string
    {
        if ((string) $this->options->get('ai_content_status', '1') !== '1') {
            throw new RuntimeException(__('AI content generation is disabled. Ask your administrator to enable Content under AI Settings.'));
        }

        $provider = (string) $this->options->get('ai_content_provider', 'openai');
        $model = (string) $this->options->get('ai_content_model', 'gpt-4o-mini');
        $seed = trim($seed);
        $siteName = trim($siteName);

        if ($seed === '' && $siteName === '') {
            throw new RuntimeException(__('Enter a short logo idea or confirm your site name first.'));
        }

        $startedAt = microtime(true);
        $this->lastOpenAiUsageMetrics = [];

        try {
            $text = match ($provider) {
                'openai' => $this->suggestLogoWithOpenAi($model, $seed, $siteName),
                default => throw new RuntimeException(__('Logo prompt suggestions currently support OpenAI as the content provider. Set AI Settings → content provider to OpenAI.')),
            };

            if (function_exists('log_ai_usage')) {
                log_ai_usage(array_merge([
                    'provider' => $provider,
                    'capability' => 'content',
                    'model' => $model,
                    'feature' => 'website-builder.logo-prompt-suggest',
                    'status' => 'success',
                    'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                ], $this->lastOpenAiUsageMetrics));
            }

            return $text;
        } catch (Throwable $exception) {
            if (function_exists('log_ai_usage')) {
                log_ai_usage([
                    'provider' => $provider,
                    'capability' => 'content',
                    'model' => $model,
                    'feature' => 'website-builder.logo-prompt-suggest',
                    'status' => 'error',
                    'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                    'error_message' => $exception->getMessage(),
                ]);
            }

            throw $exception;
        }
    }

    protected function suggestWithOpenAi(string $model, string $seed, string $projectName): string
    {
        $apiKey = trim((string) $this->options->get('ai_openai_api_key', ''));
        $baseUrl = rtrim((string) $this->options->get('ai_openai_url', 'https://api.openai.com/v1'), '/');

        if ($apiKey === '') {
            throw new RuntimeException(__('OpenAI API key is missing. Add it under Settings → AI Settings in the admin panel.'));
        }

        $verify = is_file(storage_path('ssl/cacert.pem'))
            ? (realpath(storage_path('ssl/cacert.pem')) ?: storage_path('ssl/cacert.pem'))
            : true;

        $response = Http::timeout(60)
            ->withOptions(['verify' => $verify])
            ->withToken($apiKey)
            ->acceptJson()
            ->post($baseUrl.'/chat/completions', [
                'model' => $model,
                'temperature' => 0.85,
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'You help business owners write briefs for an AI website builder. Reply with plain text only: one concise paragraph (4-8 sentences). Include business type, tone, key offerings, differentiators, and a clear call-to-action. No markdown, bullets, or JSON.',
                    ],
                    [
                        'role' => 'user',
                        'content' => $this->buildUserMessage($seed, $projectName),
                    ],
                ],
            ]);

        if (! $response->successful()) {
            $message = (string) data_get($response->json(), 'error.message', $response->body());

            throw new RuntimeException($message !== '' ? $message : __('OpenAI request failed.'));
        }

        $body = (array) $response->json();
        $this->lastOpenAiUsageMetrics = function_exists('ai_usage_from_openai_chat')
            ? ai_usage_from_openai_chat($body, $model)
            : [];

        $content = trim((string) data_get($body, 'choices.0.message.content', ''));

        if ($content === '') {
            throw new RuntimeException(__('AI returned an empty prompt. Try again.'));
        }

        return Str::limit($content, 4000, '');
    }

    protected function buildUserMessage(string $seed, string $projectName): string
    {
        $parts = ['Write a website owner brief I can paste into an AI website generator.'];

        if ($projectName !== '') {
            $parts[] = 'Business or project name: '.$projectName.'.';
        }

        if ($seed !== '') {
            $parts[] = 'Starting idea or rough notes from the owner: '.$seed;
        }

        $parts[] = 'Match the style of this example: "Online fashion boutique for women. Elegant tone. Highlight new arrivals, free returns, and style guide. CTA: Shop the collection."';

        return implode("\n", $parts);
    }

    protected function suggestLogoWithOpenAi(string $model, string $seed, string $siteName): string
    {
        $apiKey = trim((string) $this->options->get('ai_openai_api_key', ''));
        $baseUrl = rtrim((string) $this->options->get('ai_openai_url', 'https://api.openai.com/v1'), '/');

        if ($apiKey === '') {
            throw new RuntimeException(__('OpenAI API key is missing. Add it under Settings → AI Settings in the admin panel.'));
        }

        $verify = is_file(storage_path('ssl/cacert.pem'))
            ? (realpath(storage_path('ssl/cacert.pem')) ?: storage_path('ssl/cacert.pem'))
            : true;

        $response = Http::timeout(60)
            ->withOptions(['verify' => $verify])
            ->withToken($apiKey)
            ->acceptJson()
            ->post($baseUrl.'/chat/completions', [
                'model' => $model,
                'temperature' => 0.8,
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'You write short prompts for AI image generation of a square brand logo icon (emblem/mark only, no words or letters). Reply with plain text only: 2-4 sentences. Mention style, colors, symbols, and mood. No markdown or bullets.',
                    ],
                    [
                        'role' => 'user',
                        'content' => $this->buildLogoUserMessage($seed, $siteName),
                    ],
                ],
            ]);

        if (! $response->successful()) {
            $message = (string) data_get($response->json(), 'error.message', $response->body());

            throw new RuntimeException($message !== '' ? $message : __('OpenAI request failed.'));
        }

        $body = (array) $response->json();
        $this->lastOpenAiUsageMetrics = function_exists('ai_usage_from_openai_chat')
            ? ai_usage_from_openai_chat($body, $model)
            : [];

        $content = trim((string) data_get($body, 'choices.0.message.content', ''));

        if ($content === '') {
            throw new RuntimeException(__('AI returned an empty prompt. Try again.'));
        }

        return Str::limit($content, 500, '');
    }

    protected function buildLogoUserMessage(string $seed, string $siteName): string
    {
        $parts = ['Write a logo image prompt for an AI generator (icon/emblem only, no text in the image).'];

        if ($siteName !== '') {
            $parts[] = 'Site / business name: '.$siteName.'.';
        }

        if ($seed !== '') {
            $parts[] = 'Owner notes or style hints: '.$seed;
        }

        $parts[] = 'Example style: "Minimal geometric leaf emblem, eco green and white, flat vector look, friendly professional mood, no letters."';

        return implode("\n", $parts);
    }
}