<?php

namespace Modules\AdminAI\Support;

class AiUsageMetering
{
    /**
     * @return array{prompt_tokens: int, completion_tokens: int, total_tokens: int, estimated_cost: float|null}
     */
    public static function empty(): array
    {
        return [
            'prompt_tokens' => 0,
            'completion_tokens' => 0,
            'total_tokens' => 0,
            'estimated_cost' => 0.0,
        ];
    }

    /**
     * @param  array{prompt_tokens?: int|null, completion_tokens?: int|null, total_tokens?: int|null, estimated_cost?: float|null}  ...$parts
     * @return array{prompt_tokens: int, completion_tokens: int, total_tokens: int, estimated_cost: float}
     */
    public static function merge(array ...$parts): array
    {
        $merged = self::empty();

        foreach ($parts as $part) {
            if ($part === []) {
                continue;
            }

            $merged['prompt_tokens'] += (int) ($part['prompt_tokens'] ?? 0);
            $merged['completion_tokens'] += (int) ($part['completion_tokens'] ?? 0);
            $merged['total_tokens'] += (int) ($part['total_tokens'] ?? 0);
            $merged['estimated_cost'] += (float) ($part['estimated_cost'] ?? 0);
        }

        return $merged;
    }

    /**
     * @return array{prompt_tokens: int|null, completion_tokens: int|null, total_tokens: int|null, estimated_cost: float|null}
     */
    public static function fromOpenAiChatBody(array $body, string $model): array
    {
        $usage = (array) ($body['usage'] ?? []);

        if ($usage === []) {
            return [
                'prompt_tokens' => null,
                'completion_tokens' => null,
                'total_tokens' => null,
                'estimated_cost' => null,
            ];
        }

        $prompt = (int) ($usage['prompt_tokens'] ?? 0);
        $completion = (int) ($usage['completion_tokens'] ?? 0);
        $total = (int) ($usage['total_tokens'] ?? ($prompt + $completion));

        return [
            'prompt_tokens' => $prompt,
            'completion_tokens' => $completion,
            'total_tokens' => $total,
            'estimated_cost' => self::estimateTextCost($model, $prompt, $completion),
        ];
    }

    /**
     * @return array{prompt_tokens: int|null, completion_tokens: int|null, total_tokens: int|null, estimated_cost: float|null}
     */
    public static function fromGeminiGenerateBody(array $body, string $model): array
    {
        $usage = (array) ($body['usageMetadata'] ?? []);

        if ($usage === []) {
            return [
                'prompt_tokens' => null,
                'completion_tokens' => null,
                'total_tokens' => null,
                'estimated_cost' => null,
            ];
        }

        $prompt = (int) ($usage['promptTokenCount'] ?? 0);
        $completion = (int) ($usage['candidatesTokenCount'] ?? 0);
        $total = (int) ($usage['totalTokenCount'] ?? ($prompt + $completion));

        return [
            'prompt_tokens' => $prompt,
            'completion_tokens' => $completion,
            'total_tokens' => $total,
            'estimated_cost' => self::estimateTextCost($model, $prompt, $completion),
        ];
    }

    /**
     * @return array{prompt_tokens: int|null, completion_tokens: int|null, total_tokens: int|null, estimated_cost: float}
     */
    public static function forOpenAiImage(string $model, ?string $size = null, ?string $quality = null): array
    {
        return [
            'prompt_tokens' => 0,
            'completion_tokens' => 0,
            'total_tokens' => 0,
            'estimated_cost' => self::estimateImageCost($model, $size, $quality),
        ];
    }

    /**
     * @return array{prompt_tokens: int|null, completion_tokens: int|null, total_tokens: int|null, estimated_cost: float}
     */
    public static function forMediaUnit(string $model, float $estimatedCost): array
    {
        return [
            'prompt_tokens' => 0,
            'completion_tokens' => 0,
            'total_tokens' => 0,
            'estimated_cost' => round($estimatedCost, 6),
        ];
    }

    public static function estimateTextCost(string $model, int $promptTokens, int $completionTokens): float
    {
        $rates = self::resolveTextRates($model);

        $inputCost = ($promptTokens / 1_000_000) * $rates['input'];
        $outputCost = ($completionTokens / 1_000_000) * $rates['output'];

        return round($inputCost + $outputCost, 6);
    }

    public static function estimateImageCost(string $model, ?string $size = null, ?string $quality = null): float
    {
        $normalized = strtolower(trim($model));

        if (str_contains($normalized, 'dall-e-3')) {
            $isHd = strtolower((string) $quality) === 'hd';
            $isLarge = in_array((string) $size, ['1792x1024', '1024x1792'], true);

            return round($isHd ? ($isLarge ? 0.12 : 0.08) : ($isLarge ? 0.08 : 0.04), 6);
        }

        if (str_contains($normalized, 'dall-e-2')) {
            return round(0.02, 6);
        }

        if (str_contains($normalized, 'gpt-image')) {
            return round(0.04, 6);
        }

        return round(0.04, 6);
    }

    /**
     * @return array{input: float, output: float}
     */
    protected static function resolveTextRates(string $model): array
    {
        $normalized = strtolower(trim($model));

        $table = [
            'gpt-4o-mini' => ['input' => 0.15, 'output' => 0.60],
            'gpt-4o' => ['input' => 2.50, 'output' => 10.00],
            'gpt-4.1' => ['input' => 2.00, 'output' => 8.00],
            'gpt-4.1-mini' => ['input' => 0.40, 'output' => 1.60],
            'gpt-4.1-nano' => ['input' => 0.10, 'output' => 0.40],
            'gpt-3.5-turbo' => ['input' => 0.50, 'output' => 1.50],
            'o1' => ['input' => 15.00, 'output' => 60.00],
            'o1-mini' => ['input' => 3.00, 'output' => 12.00],
            'o3' => ['input' => 10.00, 'output' => 40.00],
            'o3-mini' => ['input' => 1.10, 'output' => 4.40],
            'gemini' => ['input' => 0.35, 'output' => 1.05],
        ];

        foreach ($table as $prefix => $rates) {
            if (str_contains($normalized, $prefix)) {
                return $rates;
            }
        }

        if (str_starts_with($normalized, 'gemini')) {
            return $table['gemini'];
        }

        return ['input' => 1.00, 'output' => 3.00];
    }
}