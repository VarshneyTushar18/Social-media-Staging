<?php

namespace Modules\AppAgencyOnboarding\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;
use Modules\AppAgencyOnboarding\Support\OnboardingProjectRequirementsSuggester;

class PrefillOnboardingSetupRequirementsController extends Controller
{
    public function __invoke(
        Request $request,
        AgencyOnboarding $onboarding,
        OnboardingProjectRequirementsSuggester $suggester,
    ): JsonResponse {
        $user = $request->user();

        abort_unless($user !== null && $onboarding->hasPortalProjectOnboardingAccess($user), 403);

        $project = $onboarding->resolveSetupProject($user);

        if ($project === null) {
            return response()->json([
                'ok' => false,
                'message' => __('Create a project before generating suggestions.'),
            ], 422);
        }

        $name = trim((string) ($project->name ?? ''));

        if ($name === '') {
            return response()->json([
                'ok' => false,
                'message' => __('Create a project before generating suggestions.'),
            ], 422);
        }

        $result = $suggester->suggestForProject($name, $project->website);

        if ($result === null) {
            return response()->json([
                'ok' => false,
                'message' => __('Could not generate suggestions. Check AI settings or fill manually.'),
            ], 503);
        }

        session([
            'agency_onboarding_goals_ai_suggested' => $result['goals'] !== '',
            'agency_onboarding_audience_ai_suggested' => $result['target_audience'] !== '',
        ]);

        return response()->json([
            'ok' => true,
            'goals' => $result['goals'],
            'target_audience' => $result['target_audience'],
        ]);
    }
}