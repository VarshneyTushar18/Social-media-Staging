<?php

use Illuminate\Http\Request;
use Modules\AdminUser\Models\User;
use Modules\AppAgencyOnboarding\Http\Controllers\StoreOnboardingSetupController;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;

test('setup requires goals and target audience', function () {
    $user = User::factory()->create(['is_super_admin' => true]);

    $request = Request::create('/portal/onboarding/setup', 'POST', [
        'goals' => '   ',
        'target_audience' => '',
        'monthly_budget' => '1k_5k',
        'brand_tone' => 'friendly',
        'selected_agents' => ['social', 'seo', 'email', 'website'],
    ]);
    $request->setUserResolver(fn () => $user);

    try {
        app(StoreOnboardingSetupController::class)->__invoke($request, app(AgencyOnboarding::class));
        expect(false)->toBeTrue('Expected validation exception');
    } catch (\Illuminate\Validation\ValidationException $exception) {
        expect($exception->errors()['goals'][0])->toBe(__('This field is required.'));
        expect($exception->errors()['target_audience'][0])->toBe(__('This field is required.'));
    }
});