<?php

use Illuminate\Http\Request;
use Modules\AdminUser\Models\User;
use Modules\AppAgencyOnboarding\Http\Controllers\StoreOnboardingProjectController;
use Modules\AppAgencyOnboarding\Models\AgencyProject;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;
use Modules\AppAgencyOnboarding\Support\OnboardingProjectRequirementsSuggester;

test('create project requires website', function () {
    $user = User::factory()->create(['is_super_admin' => true]);

    AgencyProject::factory()->completed()->create([
        'owner_user_id' => $user->id,
    ]);

    session(['agency_onboarding_adding_project' => true]);

    $request = Request::create('/portal/onboarding/project', 'POST', [
        'name' => 'Acme Co',
        'website' => '   ',
        'industry' => 'ecommerce',
    ]);
    $request->setUserResolver(fn () => $user);

    try {
        app(StoreOnboardingProjectController::class)->__invoke($request, app(AgencyOnboarding::class));
        expect(false)->toBeTrue('Expected validation exception');
    } catch (\Illuminate\Validation\ValidationException $exception) {
        expect($exception->errors()['website'][0])->toBe(__('This field is required.'));
    }
});

test('create project prefills goals from selected industry', function () {
    $user = User::factory()->create(['is_super_admin' => true]);

    AgencyProject::factory()->completed()->create([
        'owner_user_id' => $user->id,
    ]);

    session(['agency_onboarding_adding_project' => true]);

    $suggester = Mockery::mock(OnboardingProjectRequirementsSuggester::class);
    $suggester->shouldReceive('suggest')
        ->once()
        ->with('saas')
        ->andReturn([
            'goals' => 'Increase qualified signups.',
            'target_audience' => 'Growing B2B teams.',
        ]);
    app()->instance(OnboardingProjectRequirementsSuggester::class, $suggester);

    $request = Request::create('/portal/onboarding/project', 'POST', [
        'name' => 'Demo Project',
        'website' => 'https://demo.test',
        'industry' => 'saas',
    ]);
    $request->setUserResolver(fn () => $user);
    $session = app('session.store');
    $session->start();
    $request->setLaravelSession($session);

    app(StoreOnboardingProjectController::class)->__invoke($request, app(AgencyOnboarding::class));

    $project = AgencyProject::query()
        ->where('owner_user_id', $user->id)
        ->where('name', 'Demo Project')
        ->latest('id')
        ->first();

    expect($project)->not->toBeNull();
    expect($project->goals)->toBe('Increase qualified signups.');
    expect($project->target_audience)->toBe('Growing B2B teams.');
});

test('create project requires project name', function () {
    $user = User::factory()->create(['is_super_admin' => true]);

    AgencyProject::factory()->completed()->create([
        'owner_user_id' => $user->id,
    ]);

    session(['agency_onboarding_adding_project' => true]);

    $request = Request::create('/portal/onboarding/project', 'POST', [
        'name' => '   ',
        'website' => '',
        'industry' => 'ecommerce',
    ]);
    $request->setUserResolver(fn () => $user);

    try {
        app(StoreOnboardingProjectController::class)->__invoke($request, app(AgencyOnboarding::class));
        expect(false)->toBeTrue('Expected validation exception');
    } catch (\Illuminate\Validation\ValidationException $exception) {
        expect($exception->errors()['name'][0])->toBe(__('This field is required.'));
    }
});