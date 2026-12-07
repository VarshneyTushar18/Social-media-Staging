<?php

namespace Modules\AppWebsiteBuilder\Support;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Structured timing and counters for AI website generation (instrumentation only).
 */
final class WebsiteGenerationObservability
{
  private static ?self $current = null;

  private string $correlationId;

  /** @var array<string, mixed> */
  private array $meta = [];

  private float $startedAt;

  private string $startedAtIso;

  private ?int $websiteSiteId = null;

  private string $phase = '';

  private int $shellAiRequests = 0;

  private int $sectionAiRequests = 0;

  private int $sectionAiRequestBaseline = 0;

  private int $checkpointWrites = 0;

  private float $checkpointDurationMs = 0.0;

  private float $initialCreateDurationMs = 0.0;

  private int $duplicateSectionRetries = 0;

  /** @var list<array<string, mixed>> */
  private array $sectionEvents = [];

  private ?float $shellDurationMs = null;

  private ?bool $shellRetried = null;

  private ?bool $shellLayoutComplete = null;

  private ?string $shellLayoutSource = null;

  private ?bool $shellSuccess = null;

  private float $imageDurationMs = 0.0;

  private int $imageSlotsSelected = 0;

  private int $imageRequests = 0;

  private int $imageSuccessCount = 0;

  private int $imageFailCount = 0;

  private int $imageBatchCount = 0;

  private ?bool $imageAsyncJobDispatched = null;

  private bool $summaryLogged = false;

  private float $assemblyDurationMs = 0.0;

  private float $finalSaveDurationMs = 0.0;

  /**
   * @param  array<string, mixed>  $meta  Safe metadata only (counts, site_type, user_id optional)
   */
  public static function begin(array $meta = []): self
  {
    $instance = new self($meta);

    return $instance;
  }

  public static function activate(self $instance): void
  {
    self::$current = $instance;
  }

  public static function deactivate(): void
  {
    self::$current = null;
  }

  public static function current(): ?self
  {
    return self::$current;
  }

  public static function enabled(): bool
  {
    $value = config('website_builder.generation_observability', true);

    if (is_bool($value)) {
      return $value;
    }

    $parsed = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

    return $parsed ?? true;
  }

  /**
   * @param  array<string, mixed>  $meta
   */
  private function __construct(array $meta)
  {
    $this->correlationId = (string) Str::uuid();
    $this->startedAt = microtime(true);
    $this->startedAtIso = now()->toIso8601String();
    $this->meta = self::sanitizeMeta($meta);
  }

  public function correlationId(): string
  {
    return $this->correlationId;
  }

  public function setWebsiteSiteId(int $websiteSiteId): void
  {
    $this->websiteSiteId = $websiteSiteId;
  }

  public function enterPhase(string $phase): void
  {
    $this->phase = $phase;
  }

  public function leavePhase(): void
  {
    $this->phase = '';
  }

  public function recordGenerationStarted(): void
  {
    $this->logEvent('website_builder.generation.started', array_merge($this->meta, [
      'started_at' => $this->isoStartedAt(),
    ]));
  }

  public function recordShellStarted(): void
  {
    $this->enterPhase('shell');
    $this->logEvent('website_builder.generation.shell.started', []);
  }

  /**
   * @param  array<string, mixed>  $context
   */
  public function recordShellFinished(array $context): void
  {
    $this->leavePhase();
    $this->shellDurationMs = (float) ($context['duration_ms'] ?? 0);
    $this->shellRetried = ($context['retried'] ?? false) === true;
    $this->shellLayoutComplete = ($context['layout_complete'] ?? null);
    $this->shellLayoutSource = isset($context['layout_source'])
      ? (string) $context['layout_source']
      : null;
    $this->shellSuccess = ($context['success'] ?? true) === true;
    $this->shellAiRequests = (int) ($context['ai_request_count'] ?? $this->shellAiRequests);

    $this->logEvent('website_builder.generation.shell.finished', [
      'duration_ms' => round($this->shellDurationMs, 2),
      'ai_request_count' => $this->shellAiRequests,
      'retried' => $this->shellRetried,
      'layout_complete' => $this->shellLayoutComplete,
      'layout_source' => $this->shellLayoutSource,
      'status' => $this->shellSuccess ? 'success' : 'failure',
    ]);
  }

  public function recordShellFailed(Throwable $exception): void
  {
    $this->leavePhase();
    $this->shellSuccess = false;
    $this->logEvent('website_builder.generation.shell.failed', [
      'error' => self::safeErrorMessage($exception),
      'ai_request_count' => $this->shellAiRequests,
    ]);
  }

  public function incrementShellAiRequest(): void
  {
    if ($this->phase === 'shell') {
      $this->shellAiRequests++;
    }
  }

  public function incrementSectionAiRequest(): void
  {
    if ($this->phase === 'section') {
      $this->sectionAiRequests++;
    }
  }

  public function beginSectionAiCount(): void
  {
    $this->sectionAiRequestBaseline = $this->sectionAiRequests;
  }

  public function sectionAiRequestsSinceBaseline(): int
  {
    return max(0, $this->sectionAiRequests - $this->sectionAiRequestBaseline);
  }

  public function shellAiRequestCount(): int
  {
    return $this->shellAiRequests;
  }

  public function recordDuplicateSectionRetry(): void
  {
    $this->duplicateSectionRetries++;
  }

  /**
   * @param  array<string, mixed>  $details
   */
  public function recordSectionFinished(array $details): void
  {
    $event = [
      'page_slug' => (string) ($details['page_slug'] ?? ''),
      'section_type' => (string) ($details['section_type'] ?? ''),
      'structure_slot' => (string) ($details['structure_slot'] ?? ''),
      'duration_ms' => round((float) ($details['duration_ms'] ?? 0), 2),
      'ai_request_count' => (int) ($details['ai_request_count'] ?? 0),
      'duplicate_retry' => ($details['duplicate_retry'] ?? false) === true,
      'status' => (string) ($details['status'] ?? 'success'),
      'normalized_type' => (string) ($details['normalized_type'] ?? ''),
    ];

    $this->sectionEvents[] = $event;

    $this->logEvent('website_builder.generation.section.finished', $event);
  }

  public function recordCheckpoint(string $kind, float $durationSeconds, ?int $websiteSiteId = null): void
  {
    if ($websiteSiteId !== null) {
      $this->websiteSiteId = $websiteSiteId;
    }

    $durationMs = $durationSeconds * 1000;
    $this->checkpointWrites++;
    $this->checkpointDurationMs += $durationMs;

    if ($kind === 'initial_create') {
      $this->initialCreateDurationMs = $durationMs;
    }

    $this->logEvent('website_builder.generation.checkpoint', [
      'kind' => $kind,
      'duration_ms' => round($durationMs, 2),
      'checkpoint_index' => $this->checkpointWrites,
      'website_site_id' => $this->websiteSiteId,
    ]);
  }

  /**
   * @param  array<string, mixed>  $context
   */
  public function noteImageAsyncJobDispatched(): void
  {
    $this->imageAsyncJobDispatched = true;
  }

  public function imageAsyncJobDispatched(): ?bool
  {
    return $this->imageAsyncJobDispatched;
  }

  public function imageBatchCount(): int
  {
    return $this->imageBatchCount;
  }

  public function hasSummaryLogged(): bool
  {
    return $this->summaryLogged;
  }

  /**
   * @param  array<string, mixed>  $context
   */
  public function recordImagesFinished(array $context): void
  {
    $this->imageDurationMs = (float) ($context['duration_ms'] ?? 0);
    $this->imageSlotsSelected = (int) ($context['slots_selected'] ?? 0);
    $this->imageRequests = (int) ($context['image_requests'] ?? 0);
    $this->imageSuccessCount = (int) ($context['success_count'] ?? 0);
    $this->imageFailCount = (int) ($context['fail_count'] ?? 0);
    $this->imageBatchCount = (int) ($context['batch_count'] ?? 0);
    if (array_key_exists('async_job_dispatched', $context)) {
      $this->imageAsyncJobDispatched = ($context['async_job_dispatched'] ?? null);
    }

    $this->logEvent('website_builder.generation.images.finished', [
      'duration_ms' => round($this->imageDurationMs, 2),
      'slots_selected' => $this->imageSlotsSelected,
      'image_requests' => $this->imageRequests,
      'success_count' => $this->imageSuccessCount,
      'fail_count' => $this->imageFailCount,
      'batch_count' => $this->imageBatchCount,
      'async_job_dispatched' => $this->imageAsyncJobDispatched,
    ]);
  }

  public function recordImageBatchFinished(int $batchSize, float $durationSeconds, int $successInBatch, int $failInBatch): void
  {
    $this->imageBatchCount++;

    $this->logEvent('website_builder.generation.images.batch', [
      'batch_index' => $this->imageBatchCount,
      'batch_size' => $batchSize,
      'duration_ms' => round($durationSeconds * 1000, 2),
      'success_count' => $successInBatch,
      'fail_count' => $failInBatch,
    ]);
  }

  public function recordAssemblyFinished(float $durationSeconds): void
  {
    $this->assemblyDurationMs = $durationSeconds * 1000;

    $this->logEvent('website_builder.generation.assembly.finished', [
      'duration_ms' => round($this->assemblyDurationMs, 2),
    ]);
  }

  public function recordFinalSaveFinished(float $durationSeconds): void
  {
    $this->finalSaveDurationMs = $durationSeconds * 1000;

    $this->logEvent('website_builder.generation.final_save.finished', [
      'duration_ms' => round($this->finalSaveDurationMs, 2),
    ]);
  }

  /**
   * @param  array<string, mixed>  $payload  Generated content (counts only extracted)
   */
  public function finish(array $payload = [], ?Throwable $failure = null): void
  {
    $totals = self::countSectionsFromPayload($payload);
    $durationMs = (microtime(true) - $this->startedAt) * 1000;

    $slowestSection = null;
    $slowestMs = 0.0;
    $sectionDurations = [];

    foreach ($this->sectionEvents as $event) {
      $ms = (float) ($event['duration_ms'] ?? 0);
      $sectionDurations[] = $ms;
      if ($ms >= $slowestMs) {
        $slowestMs = $ms;
        $slowestSection = [
          'structure_slot' => $event['structure_slot'] ?? '',
          'section_type' => $event['section_type'] ?? '',
          'duration_ms' => $ms,
        ];
      }
    }

    $avgSectionMs = $sectionDurations !== []
      ? array_sum($sectionDurations) / count($sectionDurations)
      : 0.0;

    $totalAiRequests = $this->shellAiRequests + array_sum(array_column($this->sectionEvents, 'ai_request_count'));

    $imageAttempts = $this->imageSuccessCount + $this->imageFailCount;
    $imageSuccessRate = $imageAttempts > 0
      ? round($this->imageSuccessCount / $imageAttempts, 4)
      : null;

    $planned = (int) ($totals['planned'] ?? 0);
    $failed = (int) ($totals['failed'] ?? 0);
    $sectionFailureRate = $planned > 0
      ? round($failed / $planned, 4)
      : null;

    $context = [
      'correlation_id' => $this->correlationId,
      'website_site_id' => $this->websiteSiteId,
      'status' => $failure === null ? 'success' : 'failure',
      'started_at' => $this->isoStartedAt(),
      'finished_at' => now()->toIso8601String(),
      'duration_ms' => round($durationMs, 2),
      'page_count' => (int) ($totals['pages'] ?? 0),
      'sections_planned' => $planned,
      'sections_completed' => (int) ($totals['completed'] ?? 0),
      'sections_failed' => $failed,
      'duplicate_section_retries' => $this->duplicateSectionRetries,
      'shell_duration_ms' => $this->shellDurationMs !== null ? round($this->shellDurationMs, 2) : null,
      'shell_ai_requests' => $this->shellAiRequests,
      'shell_retried' => $this->shellRetried,
      'shell_layout_complete' => $this->shellLayoutComplete,
      'shell_layout_source' => $this->shellLayoutSource,
      'avg_section_duration_ms' => round($avgSectionMs, 2),
      'slowest_section' => $slowestSection,
      'image_duration_ms' => $this->imageDurationMs > 0 ? round($this->imageDurationMs, 2) : null,
      'image_slots_selected' => $this->imageSlotsSelected,
      'image_success_rate' => $imageSuccessRate,
      'section_failure_rate' => $sectionFailureRate,
      'checkpoint_writes' => $this->checkpointWrites,
      'checkpoint_total_duration_ms' => round($this->checkpointDurationMs, 2),
      'initial_create_duration_ms' => $this->initialCreateDurationMs > 0
        ? round($this->initialCreateDurationMs, 2)
        : null,
      'assembly_duration_ms' => $this->assemblyDurationMs > 0 ? round($this->assemblyDurationMs, 2) : null,
      'final_save_duration_ms' => $this->finalSaveDurationMs > 0 ? round($this->finalSaveDurationMs, 2) : null,
      'total_ai_requests' => $totalAiRequests,
      'image_async_job_dispatched' => $this->imageAsyncJobDispatched,
    ];

    $context = array_merge($this->meta, $context);

    if ($failure !== null) {
      $context['error'] = self::safeErrorMessage($failure);
    }

    $this->summaryLogged = true;
    $this->logEvent('website_builder.generation.completed', $context);
  }

  /**
   * @param  array<string, mixed>  $context
   */
  private function logEvent(string $event, array $context): void
  {
    if (! self::enabled()) {
      return;
    }

    $context = array_merge([
      'event' => $event,
      'correlation_id' => $this->correlationId,
      'website_site_id' => $this->websiteSiteId,
    ], $context);

    foreach (['user_prompt', 'prompt', 'password', 'token', 'api_key', 'generated_content', 'content'] as $forbidden) {
      unset($context[$forbidden]);
    }

    Log::info($event, $context);
  }

  private function isoStartedAt(): string
  {
    return $this->startedAtIso;
  }

  /**
   * @param  array<string, mixed>  $meta
   * @return array<string, mixed>
   */
  public static function sanitizeMeta(array $meta): array
  {
    $allowed = [
      'site_type',
      'user_id',
      'owner_user_id',
      'page_count',
      'sections_planned',
      'build_path',
      'structure_driven',
    ];

    $safe = [];

    foreach ($meta as $key => $value) {
      $key = (string) $key;
      if (in_array($key, $allowed, true)) {
        $safe[$key] = is_scalar($value) ? $value : null;
      }
    }

    foreach (['user_prompt', 'prompt', 'password', 'token', 'api_key', 'generated_content', 'content'] as $forbidden) {
      unset($safe[$forbidden]);
    }

    return $safe;
  }

  public static function safeErrorMessage(Throwable $exception): string
  {
    return mb_substr($exception->getMessage(), 0, 500);
  }

  /**
   * @param  array<string, mixed>  $payload
   * @return array{pages: int, planned: int, completed: int, failed: int}
   */
  public static function countSectionsFromPayload(array $payload): array
  {
    $plan = is_array($payload['structure_plan'] ?? null) ? $payload['structure_plan'] : [];
    $pages = is_array($plan['pages'] ?? null) ? $plan['pages'] : [];

    $planned = 0;
    $completed = 0;
    $failed = 0;

    foreach ($pages as $page) {
      if (! is_array($page)) {
        continue;
      }

      foreach ($page['sections'] ?? [] as $section) {
        if (! is_array($section)) {
          continue;
        }

        $planned++;
        $status = strtolower(trim((string) ($section['generation_status'] ?? '')));

        if ($status === WebsiteSectionSlots::STATUS_COMPLETED) {
          $completed++;
        } elseif ($status === WebsiteSectionSlots::STATUS_FAILED) {
          $failed++;
        }
      }
    }

    return [
      'pages' => count($pages),
      'planned' => $planned,
      'completed' => $completed,
      'failed' => $failed,
    ];
  }

  /**
   * @param  array{pages?: list<array<string, mixed>>}  $structurePlan
   */
  public static function countPlannedSections(array $structurePlan): int
  {
    return self::countSectionsFromPayload(['structure_plan' => $structurePlan])['planned'];
  }
}