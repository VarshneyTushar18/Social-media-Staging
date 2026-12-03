<?php

namespace Modules\AdminAI\Support;

/**
 * OpenAI image generation model slugs for admin UI and runtime resolution.
 */
final class AiOpenAiImageModel
{
    public const DEFAULT_MODEL = 'gpt-image-2.5-sunburst';

    /** @var list<string> */
    public const ADMIN_OPTIONS = [
        self::DEFAULT_MODEL,
        'gpt-image-2',
        'gpt-image-2.5-flare',
        'gpt-image-2.6-sunburst',
        'chatgpt-image-latest',
    ];

    /** @var list<string> */
    private const RETIRED_MODELS = [
        'gpt-image-1.5',
        'gpt-image-1',
        'gpt-image-1-mini',
        'dall-e-3',
        'dall-e-2',
    ];

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function adminSelectOptions(): array
    {
        $labels = [
            'gpt-image-2.5-sunburst' => 'GPT Image 2.5 Sunburst',
            'gpt-image-2' => 'GPT Image 2',
            'gpt-image-2.5-flare' => 'GPT Image 2.5 Flare',
            'gpt-image-2.6-sunburst' => 'GPT Image 2.6 Sunburst',
            'chatgpt-image-latest' => 'ChatGPT Image Latest',
        ];

        return array_map(
            static fn (string $value): array => [
                'value' => $value,
                'label' => $labels[$value] ?? $value,
            ],
            self::ADMIN_OPTIONS,
        );
    }

    public static function resolve(?string $model): string
    {
        $model = strtolower(trim((string) $model));

        if ($model === '') {
            return self::DEFAULT_MODEL;
        }

        if (in_array($model, self::RETIRED_MODELS, true)) {
            return self::DEFAULT_MODEL;
        }

        if (in_array($model, self::ADMIN_OPTIONS, true)) {
            return $model;
        }

        if (str_starts_with($model, 'gpt-image-') || $model === 'chatgpt-image-latest') {
            return $model;
        }

        return self::DEFAULT_MODEL;
    }

    public static function isKnownAdminValue(string $model): bool
    {
        return in_array(strtolower(trim($model)), self::ADMIN_OPTIONS, true);
    }
}