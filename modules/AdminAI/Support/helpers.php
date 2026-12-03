<?php

use Modules\AdminAI\Models\AiUsageLog;
use Modules\AdminAI\Support\AiOptionCatalog;
use Modules\AdminAI\Support\AiUsageMetering;

if (! function_exists('ai_usage_error_message_for_display')) {
    function ai_usage_error_message_for_display(?string $message, int $maxLength = 600): string
    {
        if ($message === null || trim($message) === '') {
            return '';
        }

        $message = trim($message);

        $message = preg_replace('/\*{6,}/', '[redacted]', $message) ?? $message;
        $message = preg_replace('/(https?:\/\/)\S{80,}/i', '$1…', $message) ?? $message;

        if (mb_strlen($message) > $maxLength) {
            return mb_substr($message, 0, $maxLength).'…';
        }

        return $message;
    }
}

if (! function_exists('ai_usage_empty')) {
    /**
     * @return array{prompt_tokens: int, completion_tokens: int, total_tokens: int, estimated_cost: float}
     */
    function ai_usage_empty(): array
    {
        return AiUsageMetering::empty();
    }
}

if (! function_exists('ai_usage_merge')) {
    /**
     * @param  array<string, mixed>  ...$parts
     * @return array{prompt_tokens: int, completion_tokens: int, total_tokens: int, estimated_cost: float}
     */
    function ai_usage_merge(array ...$parts): array
    {
        return AiUsageMetering::merge(...$parts);
    }
}

if (! function_exists('ai_usage_from_openai_chat')) {
    /**
     * @return array{prompt_tokens: int|null, completion_tokens: int|null, total_tokens: int|null, estimated_cost: float|null}
     */
    function ai_usage_from_openai_chat(array $body, string $model): array
    {
        return AiUsageMetering::fromOpenAiChatBody($body, $model);
    }
}

if (! function_exists('ai_usage_from_gemini_generate')) {
    /**
     * @return array{prompt_tokens: int|null, completion_tokens: int|null, total_tokens: int|null, estimated_cost: float|null}
     */
    function ai_usage_from_gemini_generate(array $body, string $model): array
    {
        return AiUsageMetering::fromGeminiGenerateBody($body, $model);
    }
}

if (! function_exists('ai_usage_for_openai_image')) {
    /**
     * @return array{prompt_tokens: int|null, completion_tokens: int|null, total_tokens: int|null, estimated_cost: float}
     */
    function ai_usage_for_openai_image(string $model, ?string $size = null, ?string $quality = null): array
    {
        return AiUsageMetering::forOpenAiImage($model, $size, $quality);
    }
}

if (! function_exists('log_ai_usage')) {
    function log_ai_usage(array $attributes): AiUsageLog
    {
        $model = (string) ($attributes['model'] ?? 'unknown');
        $promptTokens = $attributes['prompt_tokens'] ?? null;
        $completionTokens = $attributes['completion_tokens'] ?? null;

        if (
            ! array_key_exists('estimated_cost', $attributes)
            && $promptTokens !== null
            && $completionTokens !== null
        ) {
            $attributes['estimated_cost'] = AiUsageMetering::estimateTextCost(
                $model,
                (int) $promptTokens,
                (int) $completionTokens,
            );
        }

        return AiUsageLog::query()->create([
            'user_id' => $attributes['user_id'] ?? auth()->id(),
            'provider' => (string) ($attributes['provider'] ?? 'unknown'),
            'capability' => (string) ($attributes['capability'] ?? 'text'),
            'model' => (string) ($attributes['model'] ?? 'unknown'),
            'status' => (string) ($attributes['status'] ?? 'success'),
            'feature' => $attributes['feature'] ?? null,
            'route_name' => $attributes['route_name'] ?? request()?->route()?->getName(),
            'prompt_tokens' => $attributes['prompt_tokens'] ?? null,
            'completion_tokens' => $attributes['completion_tokens'] ?? null,
            'total_tokens' => $attributes['total_tokens'] ?? null,
            'estimated_cost' => $attributes['estimated_cost'] ?? null,
            'latency_ms' => $attributes['latency_ms'] ?? null,
            'error_message' => $attributes['error_message'] ?? null,
            'metadata' => $attributes['metadata'] ?? [],
        ]);
    }
}

if (! function_exists('ai_option_catalog')) {
    function ai_option_catalog(): AiOptionCatalog
    {
        return app(AiOptionCatalog::class);
    }
}
