<?php

use Illuminate\Support\Str;
use Modules\AdminSettings\Support\OptionStore;
use Modules\AppAgencyOnboarding\Support\OnboardingProjectRequirementsSuggester;
use Modules\AppAIStudio\Support\AiContentStudioService;

test('suggester returns null when ai content is disabled', function () {
    $options = Mockery::mock(OptionStore::class);
    $options->shouldReceive('get')->with('ai_content_status', '1')->andReturn('0');

    $suggester = new OnboardingProjectRequirementsSuggester($options);

    expect($suggester->suggest('ecommerce'))->toBeNull();
});

test('suggester normalizes ai json response', function () {
    $options = Mockery::mock(OptionStore::class);
    $options->shouldReceive('get')->with('ai_content_status', '1')->andReturn('1');

    $studio = Mockery::mock(AiContentStudioService::class);
    $studio->shouldReceive('generateOnboardingProjectRequirements')
        ->once()
        ->with('ecommerce', 'E-commerce')
        ->andReturn([
            'goals' => str_repeat('G', 6000),
            'target_audience' => 'Small business owners in North America.',
        ]);

    app()->instance(AiContentStudioService::class, $studio);

    $suggester = new OnboardingProjectRequirementsSuggester($options);
    $result = $suggester->suggest('ecommerce');

    expect($result)->not->toBeNull();
    expect(strlen($result['goals']))->toBeLessThanOrEqual(5000);
    expect($result['target_audience'])->toBe('Small business owners in North America.');
    expect(Str::length($result['goals']))->toBe(5000);
});