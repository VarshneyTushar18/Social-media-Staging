<?php

namespace Modules\AppAgencyOnboarding\Support;

use Illuminate\Support\Str;
use Modules\AdminSettings\Support\OptionStore;
use Modules\AppAIStudio\Support\AiContentStudioService;
use Throwable;

class OnboardingProjectRequirementsSuggester
{
    public function __construct(
        protected OptionStore $options,
    ) {}

    /**
     * @return array{goals: string, target_audience: string}|null
     */
    public function suggestForProject(string $projectName, ?string $website = null): ?array
    {
        if (! class_exists(AiContentStudioService::class)) {
            return null;
        }

        if ((string) $this->options->get('ai_content_status', '1') !== '1') {
            return null;
        }

        $projectName = trim($projectName);

        if ($projectName === '') {
            return null;
        }

        $website = $website !== null ? trim($website) : null;
        if ($website === '') {
            $website = null;
        }

        try {
            /** @var AiContentStudioService $studio */
            $studio = app(AiContentStudioService::class);

            $payload = $studio->generateOnboardingProjectRequirements(
                projectName: $projectName,
                website: $website,
            );

            $goals = trim((string) ($payload['goals'] ?? ''));
            $targetAudience = trim((string) ($payload['target_audience'] ?? ''));

            if ($goals === '' && $targetAudience === '') {
                return null;
            }

            return [
                'goals' => Str::limit($goals, 5000, ''),
                'target_audience' => Str::limit($targetAudience, 500, ''),
            ];
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }
}