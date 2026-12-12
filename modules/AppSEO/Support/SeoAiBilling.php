<?php

namespace Modules\AppSEO\Support;

use Modules\AdminAI\Support\AiUsageMetering;
use Modules\AdminSettings\Support\OptionStore;
use Modules\AdminUser\Models\User;
use Modules\AppCredits\Models\CreditUsageLog;
use Modules\AppCredits\Support\CreditService;
use Throwable;

final class SeoAiBilling
{
    public function __construct(
        protected CreditService $credits,
        protected OptionStore $options,
    ) {}

    public function costPreview(User $user): int
    {
        return $this->credits->costFor($user, 'seo_health_check_ai');
    }

    /**
     * @param  array<string, mixed>  $usage
     */
    public function chargeAfterSuccess(
        User $billingUser,
        string $idempotencyKey,
        array $usage,
        int $auditRunId,
    ): CreditUsageLog {
        $model = (string) ($usage['model'] ?? $this->options->get('ai_seo_model', $this->options->get('ai_content_model', 'unknown')));
        $promptTokens = (int) ($usage['prompt_tokens'] ?? 0);
        $completionTokens = (int) ($usage['completion_tokens'] ?? 0);
        $estimatedUsd = $this->estimateUsd($model, $promptTokens, $completionTokens, $usage);

        return $this->credits->consume($billingUser, 'seo_health_check_ai', [
            'idempotency_key' => $idempotencyKey,
            'feature' => 'seo.health-check',
            'ai_provider' => 'openai',
            'ai_model' => $model,
            'input_tokens' => $promptTokens > 0 ? $promptTokens : null,
            'output_tokens' => $completionTokens > 0 ? $completionTokens : null,
            'estimated_usd_cost' => $estimatedUsd,
            'metadata' => [
                'audit_run_id' => $auditRunId,
            ],
        ]);
    }

    public function refundOnFailure(CreditUsageLog $charge, Throwable $exception): void
    {
        $this->credits->refund($charge, $exception->getMessage());
    }

    /**
     * @param  array<string, mixed>  $usage
     */
    protected function estimateUsd(string $model, int $promptTokens, int $completionTokens, array $usage): ?float
    {
        if (isset($usage['estimated_cost']) && is_numeric($usage['estimated_cost'])) {
            return (float) $usage['estimated_cost'];
        }

        $prices = json_decode((string) $this->options->get('ai_model_prices', '{}'), true);
        if (is_array($prices) && isset($prices[$model]) && is_array($prices[$model])) {
            $in = (float) ($prices[$model]['input_per_1m_usd'] ?? 0);
            $out = (float) ($prices[$model]['output_per_1m_usd'] ?? 0);

            return round(($promptTokens / 1_000_000) * $in + ($completionTokens / 1_000_000) * $out, 6);
        }

        return AiUsageMetering::estimateTextCost($model, $promptTokens, $completionTokens);
    }
}