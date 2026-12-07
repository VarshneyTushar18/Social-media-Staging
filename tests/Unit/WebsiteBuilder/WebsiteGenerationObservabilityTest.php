<?php

use Illuminate\Support\Facades\Log;
use Modules\AppWebsiteBuilder\Support\WebsiteGenerationObservability;
use Modules\AppWebsiteBuilder\Support\WebsiteSectionSlots;

/**
 * @param  callable(array<string, mixed>): bool|null  $contextCheck
 */
function expectObservabilityInfoLogged(string $message, ?callable $contextCheck = null): void
{
    Log::shouldHaveReceived('info')->withArgs(function ($loggedMessage, $context) use ($message, $contextCheck) {
        if ($loggedMessage !== $message) {
            return false;
        }

        if ($contextCheck === null) {
            return true;
        }

        return $contextCheck($context);
    })->atLeast()->once();
}

beforeEach(function () {
    config(['website_builder.generation_observability' => true]);
    WebsiteGenerationObservability::deactivate();
    Log::spy();
});

afterEach(function () {
    WebsiteGenerationObservability::deactivate();
});

test('begin assigns correlation id and logs started event', function () {
    $obs = WebsiteGenerationObservability::begin(['site_type' => 'gaming', 'owner_user_id' => 42]);
    WebsiteGenerationObservability::activate($obs);
    $obs->recordGenerationStarted();

    expect($obs->correlationId())->not->toBe('');

    expectObservabilityInfoLogged('website_builder.generation.started', function (array $context) {
        return isset($context['correlation_id'])
            && ($context['site_type'] ?? '') === 'gaming'
            && ($context['owner_user_id'] ?? 0) === 42
            && ! isset($context['user_prompt']);
    });
});

test('sanitize meta strips sensitive keys', function () {
    $safe = WebsiteGenerationObservability::sanitizeMeta([
        'site_type' => 'cafe',
        'user_prompt' => 'secret brief',
        'api_key' => 'sk-test',
    ]);

    expect($safe)->toBe(['site_type' => 'cafe'])
        ->and($safe)->not->toHaveKey('user_prompt')
        ->and($safe)->not->toHaveKey('api_key');
});

test('shell and section events log without content', function () {
    $obs = WebsiteGenerationObservability::begin([]);
    WebsiteGenerationObservability::activate($obs);

    $obs->recordShellStarted();
    $obs->enterPhase('shell');
    $obs->incrementShellAiRequest();
    $obs->recordShellFinished([
        'duration_ms' => 1200,
        'retried' => true,
        'layout_complete' => true,
        'layout_source' => 'ai',
        'ai_request_count' => 2,
        'success' => true,
    ]);

    $obs->enterPhase('section');
    $obs->beginSectionAiCount();
    $obs->incrementSectionAiRequest();
    $obs->recordSectionFinished([
        'page_slug' => 'home',
        'section_type' => 'about',
        'structure_slot' => 'home:about:2',
        'duration_ms' => 800,
        'ai_request_count' => 1,
        'duplicate_retry' => false,
        'status' => 'success',
        'normalized_type' => 'about',
    ]);

    expectObservabilityInfoLogged('website_builder.generation.shell.finished', function (array $context) {
        return ($context['layout_source'] ?? '') === 'ai'
            && ($context['retried'] ?? false) === true;
    });

    expectObservabilityInfoLogged('website_builder.generation.section.finished', function (array $context) {
        return ($context['structure_slot'] ?? '') === 'home:about:2';
    });
});

test('image batch and checkpoint events log structured fields', function () {
    $obs = WebsiteGenerationObservability::begin([]);
    $obs->recordImageBatchFinished(3, 1.5, 2, 1);
    $obs->recordCheckpoint('update', 0.02, 99);

    expectObservabilityInfoLogged('website_builder.generation.images.batch', function (array $context) {
        return ($context['batch_size'] ?? 0) === 3;
    });

    expectObservabilityInfoLogged('website_builder.generation.checkpoint', function (array $context) {
        return ($context['kind'] ?? '') === 'update';
    });
});

test('finish summary includes aggregate metrics', function () {
    $obs = WebsiteGenerationObservability::begin(['sections_planned' => 2]);
    WebsiteGenerationObservability::activate($obs);

    $obs->recordSectionFinished([
        'page_slug' => 'home',
        'section_type' => 'hero',
        'structure_slot' => 'home:hero:1',
        'duration_ms' => 500,
        'ai_request_count' => 1,
        'duplicate_retry' => false,
        'status' => 'success',
        'normalized_type' => 'hero',
    ]);
    $obs->recordSectionFinished([
        'page_slug' => 'home',
        'section_type' => 'about',
        'structure_slot' => 'home:about:2',
        'duration_ms' => 1500,
        'ai_request_count' => 1,
        'duplicate_retry' => false,
        'status' => 'success',
        'normalized_type' => 'about',
    ]);

    $payload = [
        'structure_plan' => [
            'pages' => [[
                'slug' => 'home',
                'sections' => [
                    ['generation_status' => WebsiteSectionSlots::STATUS_COMPLETED],
                    ['generation_status' => WebsiteSectionSlots::STATUS_FAILED],
                ],
            ]],
        ],
    ];

    $obs->finish($payload);

    expectObservabilityInfoLogged('website_builder.generation.completed', function (array $context) {
        return isset($context['duration_ms'])
            && isset($context['slowest_section']['duration_ms'])
            && (float) ($context['slowest_section']['duration_ms'] ?? 0) === 1500.0
            && isset($context['total_ai_requests'])
            && isset($context['section_failure_rate']);
    });
});

test('finish records failure context safely', function () {
    $obs = WebsiteGenerationObservability::begin([]);
    $obs->finish([], new \RuntimeException('OpenAI request failed'));

    expectObservabilityInfoLogged('website_builder.generation.completed', function (array $context) {
        return ($context['status'] ?? '') === 'failure';
    });
});

test('observability disabled skips logging', function () {
    config(['website_builder.generation_observability' => false]);
    Log::spy();

    $obs = WebsiteGenerationObservability::begin([]);
    $obs->recordGenerationStarted();

    Log::shouldNotHaveReceived('info');
});

test('duplicate retry counter increments', function () {
    $obs = WebsiteGenerationObservability::begin([]);
    $obs->recordDuplicateSectionRetry();
    $obs->recordDuplicateSectionRetry();

    $obs->finish([
        'structure_plan' => ['pages' => []],
    ]);

    expectObservabilityInfoLogged('website_builder.generation.completed', function (array $context) {
        return ($context['duplicate_section_retries'] ?? 0) === 2;
    });
});