<?php

namespace Modules\AppAgencyOnboarding\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Route;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;
use Modules\AppAgencyOnboarding\Support\OnboardingProjectRequirementsSuggester;

class StoreOnboardingProjectController extends Controller
{
    public function __invoke(Request $request, AgencyOnboarding $onboarding): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user !== null && ! $user->isTeamProvisionedMember() && $onboarding->hasPortalProjectOnboardingAccess($user), 403);

        $request->merge([
            'name' => trim((string) $request->input('name', '')),
            'website' => trim((string) $request->input('website', '')),
            'industry' => trim((string) $request->input('industry', '')),
        ]);

        $requiredMessage = __('This field is required.');

        $validated = $request->validate(
            [
                'name' => ['required', 'string', 'max:255'],
                'website' => ['required', 'string', 'max:500'],
                'industry' => ['required', 'string', 'max:120'],
            ],
            [
                'name.required' => $requiredMessage,
                'website.required' => $requiredMessage,
                'industry.required' => $requiredMessage,
            ],
            [
                'name' => __('project name'),
                'website' => __('website'),
                'industry' => __('industry'),
            ],
        );

        $validated['industry'] = $validated['industry'] !== '' ? $validated['industry'] : 'ecommerce';

        if ($request->routeIs('portal.projects.store')) {
            abort_unless($onboarding->isAddingAdditionalProject(), 403);
            $addingAdditionalProject = true;
        } else {
            abort_if($onboarding->isAddingAdditionalProject(), 404);
            $addingAdditionalProject = false;
        }

        $selectedAgents = null;

        if ($addingAdditionalProject) {
            $agentPayload = $request->validate(
                [
                    'selected_agents' => ['required', 'array', 'min:1'],
                    'selected_agents.*' => ['string', 'in:social,seo,email,website'],
                ],
                [
                    'selected_agents.required' => __('Choose at least one agent.'),
                    'selected_agents.min' => __('Choose at least one agent.'),
                ],
            );

            $selectedAgents = array_values(array_unique($agentPayload['selected_agents']));
        }

        $project = $onboarding->persistProjectFromOnboarding($user, $validated);

        if (! $addingAdditionalProject) {
            $requirements = app(OnboardingProjectRequirementsSuggester::class)->suggest($validated['industry']);

            if ($requirements !== null) {
                $project->forceFill([
                    'goals' => $requirements['goals'],
                    'target_audience' => $requirements['target_audience'],
                ]);

                if ($project->exists) {
                    $project->save();
                    $project = $project->fresh() ?? $project;
                }

                $onboarding->rememberProjectDraft($user, $project);

                session([
                    'agency_onboarding_goals_ai_suggested' => true,
                    'agency_onboarding_audience_ai_suggested' => true,
                ]);
            }
        }

        if ($addingAdditionalProject) {
            $project = $onboarding->finalizeAdditionalProject($user, $project, $selectedAgents);
            $request->session()->save();

            $routeName = Route::has('portal.dashboard')
                ? 'portal.dashboard'
                : $onboarding->launchRoute($user, $project);

            return redirect()->route(
                $routeName,
                $onboarding->launchRouteParameters($user, $project),
            );
        }

        session(['agency_onboarding_project_ready' => true]);
        $request->session()->save();

        return redirect()->route('portal.onboarding.setup');
    }
}
