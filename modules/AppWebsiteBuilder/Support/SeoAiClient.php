<?php

namespace Modules\AppWebsiteBuilder\Support;

use Modules\AdminSettings\Support\OptionStore;
use RuntimeException;
use Throwable;

/**
 * v1: wraps the existing OpenAI JSON interpret path (WebsiteAuditService logic).
 */
final class SeoAiClient
{
    public function __construct(
        protected OptionStore $options,
        protected WebsiteAuditService $auditService,
    ) {}

    /**
     * @param  array{source: string, label: string, payload: string}  $context
     * @param  array<string, mixed>  $technical
     * @return array{result: array<string, mixed>, usage: array<string, mixed>}
     */
    public function interpret(array $context, array $technical): array
    {
        $provider = (string) $this->options->get('ai_seo_provider', $this->options->get('ai_content_provider', 'openai'));
        if ((string) $this->options->get('ai_seo_status', $this->options->get('ai_content_status', '1')) !== '1') {
            throw new RuntimeException(__('SEO AI interpretation is disabled.'));
        }

        if ($provider !== 'openai') {
            throw new RuntimeException(__('SEO AI interpretation currently requires OpenAI.'));
        }

        try {
            $result = $this->auditService->analyzeWithAiForRunner($context, $technical);
            $usage = $this->auditService->lastOpenAiUsageMetrics();

            return [
                'result' => SeoAiOutputValidator::validateInterpret($result),
                'usage' => is_array($usage) ? $usage : [],
            ];
        } catch (Throwable $exception) {
            throw $exception;
        }
    }
}