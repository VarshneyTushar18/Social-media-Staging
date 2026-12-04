<?php

use Illuminate\Http\Request;
use Modules\AdminUser\Models\User;
use Modules\AppAgencyOnboarding\Http\Controllers\PrefillOnboardingSetupRequirementsController;
use Modules\AppAgencyOnboarding\Models\AgencyProject;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;
use Modules\AppAgencyOnboarding\Support\OnboardingProjectRequirementsSuggester;

test('setup prefill endpoint returns suggestions json', function () {
    $user = User::factory()->create(['is_super_admin' => true]);

    $project = AgencyProject::factory()->create([
        'owner_user_id' => $user->id,
        'name' => 'Demo Project',
        'website' => 'https://example.test',
        'industry' => 'ecommerce',
        'setup_completed_at' => null,
    ]);

    session([
        'agency_onboarding_project_ready' => true,
        'agency_onboarding_active_project_id' => $project->id,
        'agency_onboarding_project_draft' => [
            'id' => $project->id,
            'name' => $project->name,
            'website' => $project->website,
            'industry' => $project->industry,
        ],
    ]);

    $suggester = Mockery::mock(OnboardingProjectRequirementsSuggester::class);
    $suggester->shouldReceive('suggest')
        ->once()
        ->with('ecommerce')
        ->andReturn([
            'goals' => 'Grow online sales.',
            'target_audience' => 'Busy parents.',
        ]);

    app()->instance(OnboardingProjectRequirementsSuggester::class, $suggester);

    $request = Request::create('/portal/onboarding/setup/prefill', 'POST');
    $request->setUserResolver(fn () => $user);

    $response = app(PrefillOnboardingSetupRequirementsController::class)->__invoke(
        $request,
        app(AgencyOnboarding::class),
        $suggester,
    );

    expect($response->getStatusCode())->toBe(200);
    expect($response->getData(true))->toMatchArray([
        'ok' => true,
        'goals' => 'Grow online sales.',
        'target_audience' => 'Busy parents.',
    ]);
});