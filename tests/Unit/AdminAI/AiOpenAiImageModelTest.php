<?php

use Modules\AdminAI\Support\AiOpenAiImageModel;

test('retired openai image models map to default sunburst', function (): void {
    expect(AiOpenAiImageModel::resolve('gpt-image-1.5'))->toBe(AiOpenAiImageModel::DEFAULT_MODEL);
    expect(AiOpenAiImageModel::resolve('gpt-image-1'))->toBe(AiOpenAiImageModel::DEFAULT_MODEL);
    expect(AiOpenAiImageModel::resolve('dall-e-3'))->toBe(AiOpenAiImageModel::DEFAULT_MODEL);
});

test('current openai image models pass through resolve', function (): void {
    expect(AiOpenAiImageModel::resolve('gpt-image-2.5-sunburst'))->toBe('gpt-image-2.5-sunburst');
    expect(AiOpenAiImageModel::resolve('chatgpt-image-latest'))->toBe('chatgpt-image-latest');
});

test('admin options exclude retired models', function (): void {
    $values = array_column(AiOpenAiImageModel::adminSelectOptions(), 'value');

    expect($values)->not->toContain('gpt-image-1.5', 'gpt-image-1', 'dall-e-3');
    expect($values[0])->toBe(AiOpenAiImageModel::DEFAULT_MODEL);
});