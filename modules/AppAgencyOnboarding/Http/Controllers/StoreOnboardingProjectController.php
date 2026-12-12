<?php

namespace Modules\AppAgencyOnboarding\Http\Controllers;

use App\Support\NamedEntityInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Route;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;
use Modules\AppAgencyOnboarding\Support\OnboardingProjectRequirementsSuggester;
use Modules\AppWebsiteBuilder\Support\WebsiteUrlInput;

class StoreOnboardingProjectController extends Controller
{
    public function __invoke(Request $request, AgencyOnboarding $onboarding): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user !== null && ! $user->isTeamProvisionedMember() && $onboarding->hasPortalProjectOnboardingAccess($user), 403);

        $request->merge([
            'name' => NamedEntityInput::normalize((string) $request->input('name', '')),
            'website' => WebsiteUrlInput::normalize((string) $request->input('website', '')),
        ]);

        $validated = $request->validate(
            [
                'name' => NamedEntityInput::rules(2, 100),
                'website' => WebsiteUrlInput::rules(required: true, max: 255),
            ],
            array_merge(
                NamedEntityInput::messages('name', __('Project name'), 2, 100),
                WebsiteUrlInput::messages('website', 255),
            ),
            [
                'name' => __('project name'),
                'website' => __('website'),
            ],
        );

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
            $requirements = app(OnboardingProjectRequirementsSuggester::class)->suggestForProject(
                $validated['name'],
                $validated['website'] ?? null,
            );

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
