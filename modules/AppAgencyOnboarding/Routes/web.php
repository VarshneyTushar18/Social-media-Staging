<?php

use Illuminate\Support\Facades\Route;
use Modules\AppAgencyOnboarding\Http\Controllers\OnboardingHomeController;
use Modules\AppAgencyOnboarding\Http\Controllers\StoreOnboardingPlanController;
use Modules\AppAgencyOnboarding\Http\Controllers\StoreOnboardingProjectController;
use Modules\AppAgencyOnboarding\Http\Controllers\CancelAdditionalProjectController;
use Modules\AppAgencyOnboarding\Http\Controllers\CompletePortalWorkspaceTourController;
use Modules\AppAgencyOnboarding\Http\Controllers\PrefillOnboardingSetupRequirementsController;
use Modules\AppAgencyOnboarding\Http\Controllers\StoreOnboardingSetupController;
use Modules\AppAgencyOnboarding\Http\Controllers\DeleteAgencyProjectController;
use Modules\AppAgencyOnboarding\Http\Controllers\SwitchAgencyProjectController;
use Modules\AppAgencyOnboarding\Http\Controllers\RemoveAgencyWorkspaceMemberController;
use Modules\AppAgencyOnboarding\Http\Controllers\UpdateAgencyProjectController;
use Modules\AppAgencyOnboarding\Livewire\OnboardingPlan;
use Modules\AppAgencyOnboarding\Livewire\OnboardingProject;
use Modules\AppAgencyOnboarding\Livewire\OnboardingSetup;

Route::middleware(['web', 'auth'])->group(function (): void {
    Route::redirect('portal/main', '/portal/dashboard')->name('portal.main');

    Route::post('portal/dashboard/tour/complete', CompletePortalWorkspaceTourController::class)
        ->name('portal.dashboard.tour.complete');

    Route::delete('portal/dashboard/members/remove', RemoveAgencyWorkspaceMemberController::class)
        ->name('portal.dashboard.members.remove');

    Route::get('portal/onboarding', OnboardingHomeController::class)->name('portal.onboarding');

    Route::prefix('portal/onboarding')->name('portal.onboarding.')->group(function (): void {
        Route::post('plan', StoreOnboardingPlanController::class)->name('plan.store');
        Route::livewire('plan', OnboardingPlan::class)->name('plan');
        Route::post('project', StoreOnboardingProjectController::class)->name('project.store');
        Route::livewire('project', OnboardingProject::class)->name('project');
        Route::post('setup', StoreOnboardingSetupController::class)->name('setup.store');
        Route::post('setup/prefill', PrefillOnboardingSetupRequirementsController::class)->name('setup.prefill');
        Route::livewire('setup', OnboardingSetup::class)->name('setup');
    });

    Route::post('portal/projects/switch', SwitchAgencyProjectController::class)->name('portal.projects.switch');
    Route::patch('portal/projects/update', UpdateAgencyProjectController::class)->name('portal.projects.update');
    Route::delete('portal/projects/delete', DeleteAgencyProjectController::class)->name('portal.projects.destroy');
    Route::post('portal/projects/new', StoreOnboardingProjectController::class)->name('portal.projects.store');
    Route::livewire('portal/projects/new', OnboardingProject::class)->name('portal.projects.create');
    Route::get('portal/projects/new/cancel', CancelAdditionalProjectController::class)->name('portal.projects.create.cancel');
});
