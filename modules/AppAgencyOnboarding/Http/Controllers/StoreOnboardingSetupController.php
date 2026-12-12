<?php

namespace Modules\AppAgencyOnboarding\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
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
            ? array_values(array_unique(array_filter($submittedAgents, fn ($key) => is_string($key) && $key !== '')))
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
                'goals' => ['required', 'string', 'min:3', 'max:5000', 'regex:/\p{L}/u'],
                'target_audience' => ['required', 'string', 'min:3', 'max:500', 'regex:/\p{L}/u'],
                'monthly_budget' => ['required', 'string', 'max:120', Rule::in(array_map('strval', array_keys((array) config('modules.appagencyonboarding.budget_options', []))))],
                'brand_tone' => ['required', 'string', 'max:120', Rule::in(array_map('strval', array_keys((array) config('modules.appagencyonboarding.brand_tone_options', []))))],
                'selected_agents' => ['required', 'array', 'min:1', 'max:4'],
                'selected_agents.*' => ['string', 'in:social,seo,email,website'],
            ],
            [
                'goals.required' => $requiredMessage,
                'goals.min' => __('Goals must be at least 3 characters.'),
                'goals.max' => __('Goals must be 5000 characters or fewer.'),
                'goals.regex' => __('Goals must include letters, not only numbers or symbols.'),
                'target_audience.required' => $requiredMessage,
                'target_audience.min' => __('Target audience must be at least 3 characters.'),
                'target_audience.max' => __('Target audience must be 500 characters or fewer.'),
                'target_audience.regex' => __('Target audience must include letters, not only numbers or symbols.'),
                'monthly_budget.required' => $requiredMessage,
                'monthly_budget.in' => __('Choose a monthly budget from the list.'),
                'brand_tone.required' => $requiredMessage,
                'brand_tone.in' => __('Choose a brand tone from the list.'),
                'selected_agents.required' => __('Choose at least one agent.'),
                'selected_agents.min' => __('Choose at least one agent.'),
                'selected_agents.max' => __('Choose agents from the list.'),
                'selected_agents.*.in' => __('Choose agents from the list.'),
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
