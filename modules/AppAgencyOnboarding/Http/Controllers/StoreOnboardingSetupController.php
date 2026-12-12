<?php

namespace Modules\AppAgencyOnboarding\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;
use Modules\AppAgencyOnboarding\Support\AgentCatalog;

class StoreOnboardingSetupController extends Controller
{
    public function __invoke(Request $request, AgencyOnboarding $onboarding): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user !== null && $onboarding->hasPortalProjectOnboardingAccess($user), 403);

        $submittedAgents = $request->input('selected_agents');
        $normalizedAgents = is_array($submittedAgents)
            ? array_values(array_filter($submittedAgents, fn ($key) => is_string($key) && $key !== ''))
            : [];

        if ($normalizedAgents === []) {
            $normalizedAgents = array_keys(AgentCatalog::all());
        }

        $request->merge([
            'goals' => trim((string) $request->input('goals', '')),
            'target_audience' => trim((string) $request->input('target_audience', '')),
            'monthly_budget' => trim((string) $request->input('monthly_budget', '')),
            'brand_tone' => trim((string) $request->input('brand_tone', '')),
            'selected_agents' => $normalizedAgents,
        ]);

        $requiredMessage = __('This field is required.');

        $validated = $request->validate(
            [
                'goals' => ['required', 'string', 'max:5000'],
                'target_audience' => ['required', 'string', 'max:500'],
                'monthly_budget' => ['required', 'string', 'max:120'],
                'brand_tone' => ['required', 'string', 'max:120'],
                'selected_agents' => ['required', 'array', 'min:1'],
                'selected_agents.*' => ['string', 'in:social,seo,email,website'],
            ],
            [
                'goals.required' => $requiredMessage,
                'target_audience.required' => $requiredMessage,
                'monthly_budget.required' => $requiredMessage,
                'brand_tone.required' => $requiredMessage,
                'selected_agents.required' => __('Choose at least one agent.'),
                'selected_agents.min' => __('Choose at least one agent.'),
            ],
            [
                'goals' => __('goals'),
                'target_audience' => __('target audience'),
                'monthly_budget' => __('monthly budget'),
                'brand_tone' => __('brand tone'),
            ],
        );

        $validated['selected_agents'] = array_values(array_unique($validated['selected_agents']));

        try {
            $project = $onboarding->completeProjectSetup($user, $validated);
            $user = $user->fresh() ?? $user;
        } catch (\InvalidArgumentException $exception) {
            return redirect()
                ->route('portal.onboarding.setup')
                ->withInput()
                ->withErrors(['selected_agents' => $exception->getMessage()]);
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()
                ->route('portal.onboarding.setup')
                ->withInput()
                ->withErrors(['selected_agents' => __('Could not launch. Try again or finish creating your project first.')]);
        }

        $request->session()->forget([
            'agency_onboarding_goals_ai_suggested',
            'agency_onboarding_audience_ai_suggested',
        ]);
        $request->session()->save();

        return redirect()->route(
            \Illuminate\Support\Facades\Route::has('portal.dashboard')
                ? 'portal.dashboard'
                : $onboarding->launchRoute($user, $project),
            $onboarding->launchRouteParameters($user, $project),
        );
    }
}
