<?php

use Modules\AdminSettings\Support\OptionStore;
use Modules\AdminUser\Models\User;
use Modules\AppAIStudio\Support\AiContentStudioService;
use Modules\AppCredits\Support\CreditService;
use Modules\AppWebsiteBuilder\Support\WebsitePromptImageGenerationException;
use Modules\AppWebsiteBuilder\Support\WebsitePromptImagePipeline;

beforeEach(function (): void {
    $store = Mockery::mock(OptionStore::class);
    $store->shouldReceive('get')->with('ai_image_status', '1')->andReturn('1');
    app()->instance(OptionStore::class, $store);

    $credits = Mockery::mock(CreditService::class);
    $credits->shouldReceive('ensureCanConsume')->byDefault();
    app()->instance(CreditService::class, $credits);
});

afterEach(function (): void {
    Mockery::close();
});

/**
 * @return array<string, mixed>
 */
function promptImageTestContent(): array
{
    return [
        'user_prompt' => 'Technology business website with modern professional imagery.',
        'use_ai_images' => true,
        'site_logo_declined' => true,
        'hero_image_query' => 'modern technology workspace',
        'sections' => [
            ['type' => 'about', 'image_query' => 'team collaboration'],
            ['type' => 'contact', 'image_query' => 'welcoming office reception'],
        ],
    ];
}

function promptImageTestUser(): User
{
    $user = new User;
    $user->forceFill(['id' => 99, 'name' => 'Pipeline Tester', 'email' => 'pipeline@test.example']);

    return $user;
}

test('records OpenAI slot failures when image generation throws', function (): void {
    $studio = Mockery::mock(AiContentStudioService::class);
    $studio->shouldReceive('generateOwnedImagesParallel')
        ->once()
        ->andReturn(['', '', '']);
    $studio->shouldReceive('generateOwnedImage')
        ->andThrow(new RuntimeException('OpenAI API key is missing.'));

    app()->instance(AiContentStudioService::class, $studio);

    $content = promptImageTestContent();

    try {
        WebsitePromptImagePipeline::generateForContent(promptImageTestUser(), $content, 81);
        expect(false)->toBeTrue('Expected WebsitePromptImageGenerationException');
    } catch (WebsitePromptImageGenerationException $exception) {
        expect($exception->getMessage())->toContain('hero_background');
        expect($exception->slotErrors)->not->toBeEmpty();

        $messages = array_column($exception->slotErrors, 'message');
        expect(collect($messages)->join(' '))->toContain('OpenAI API key is missing');

        $slots = array_column($exception->slotErrors, 'slot');
        expect($slots)->toContain('hero_background');
        expect($exception->content['ai_images_slot_errors'] ?? null)->not->toBeNull();
    }
});

test('records credit-related slot failures', function (): void {
    $studio = Mockery::mock(AiContentStudioService::class);
    $studio->shouldReceive('generateOwnedImagesParallel')->andReturn(['', '', '']);
    $studio->shouldReceive('generateOwnedImage')
        ->andThrow(new RuntimeException('Not enough credits to perform this action.'));

    app()->instance(AiContentStudioService::class, $studio);

    try {
        WebsitePromptImagePipeline::generateForContent(promptImageTestUser(), promptImageTestContent(), 81);
        expect(false)->toBeTrue('Expected WebsitePromptImageGenerationException');
    } catch (WebsitePromptImageGenerationException $exception) {
        $messages = array_column($exception->slotErrors, 'message');
        expect(collect($messages)->join(' '))->toContain('Not enough credits');
    }
});

test('records storage and public URL slot failures', function (): void {
    $studio = Mockery::mock(AiContentStudioService::class);
    $studio->shouldReceive('generateOwnedImagesParallel')->andReturn(['', '', '']);
    $studio->shouldReceive('generateOwnedImage')
        ->andThrow(new RuntimeException('AI image was saved but has no public URL.'));

    app()->instance(AiContentStudioService::class, $studio);

    try {
        WebsitePromptImagePipeline::generateForContent(promptImageTestUser(), promptImageTestContent(), 81);
        expect(false)->toBeTrue('Expected WebsitePromptImageGenerationException');
    } catch (WebsitePromptImageGenerationException $exception) {
        $messages = array_column($exception->slotErrors, 'message');
        expect(collect($messages)->join(' '))->toContain('no public URL');

        $failedSlots = array_values(array_unique(array_column($exception->slotErrors, 'slot')));
        expect(count($failedSlots))->toBeGreaterThanOrEqual(3);
    }
});

test('records multiple slot errors when parallel batch throws', function (): void {
    $studio = Mockery::mock(AiContentStudioService::class);
    $studio->shouldReceive('generateOwnedImagesParallel')
        ->once()
        ->andThrow(new RuntimeException('AI image generation request failed.'));
    $studio->shouldReceive('generateOwnedImage')
        ->andThrow(new RuntimeException('AI image generation request failed.'));

    app()->instance(AiContentStudioService::class, $studio);

    try {
        WebsitePromptImagePipeline::generateForContent(promptImageTestUser(), promptImageTestContent(), 81);
        expect(false)->toBeTrue('Expected WebsitePromptImageGenerationException');
    } catch (WebsitePromptImageGenerationException $exception) {
        expect(count($exception->slotErrors))->toBeGreaterThanOrEqual(3);

        $stages = array_map(
            static fn (array $row): string => (string) ($row['context']['stage'] ?? ''),
            $exception->slotErrors,
        );
        expect(collect($stages)->join(' '))->toContain('parallel_fallback');
    }
});

test('preserves successful slots when another slot fails', function (): void {
    $heroUrl = 'https://cdn.example.test/storage/hero-ai-abc123.png';

    $studio = Mockery::mock(AiContentStudioService::class);
    $studio->shouldReceive('generateOwnedImagesParallel')
        ->once()
        ->andReturn([$heroUrl, '', '']);
    $studio->shouldReceive('generateOwnedImage')
        ->andThrow(new RuntimeException('Website image generation failed: upstream error'));

    app()->instance(AiContentStudioService::class, $studio);

    $content = promptImageTestContent();

    try {
        WebsitePromptImagePipeline::generateForContent(promptImageTestUser(), $content, 81);
        expect(false)->toBeTrue('Expected WebsitePromptImageGenerationException');
    } catch (WebsitePromptImageGenerationException $exception) {
        expect($exception->content['hero_image_url'])->toBe($heroUrl);

        $failedSlots = array_column($exception->slotErrors, 'slot');
        expect($failedSlots)->not->toContain('hero_background');
        expect(collect($failedSlots)->intersect(['about', 'contact'])->count())->toBeGreaterThanOrEqual(1);
    }
});

test('sanitize diagnostic message redacts api key patterns', function (): void {
    $raw = 'Request failed: api_key=sk-testsecretkey1234567890 Bearer abc.def.ghi';

    $sanitized = WebsitePromptImagePipeline::sanitizeDiagnosticMessage($raw);

    expect($sanitized)->not->toContain('sk-testsecretkey1234567890');
    expect($sanitized)->toContain('[redacted]');
});