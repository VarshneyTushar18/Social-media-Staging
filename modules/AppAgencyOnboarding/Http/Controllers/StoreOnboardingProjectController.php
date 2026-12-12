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
            'name' => preg_replace('/\s+/', ' ', trim((string) $request->input('name', ''))),
            'website' => self::normalizeWebsite((string) $request->input('website', '')),
        ]);

        $requiredMessage = __('This field is required.');

        $validated = $request->validate(
            [
                'name' => ['required', 'string', 'min:2', 'max:100', 'regex:/\p{L}/u'],
                'website' => [
                    'required',
                    'string',
                    'max:255',
                    'url:http,https',
                    function (string $attribute, mixed $value, \Closure $fail): void {
                        $host = strtolower((string) parse_url((string) $value, PHP_URL_HOST));

                        if (preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,24}$/', $host) !== 1) {
                            $fail(__('Enter a valid website, for example yoursite.com.'));
                        }
                    },
                ],
            ],
            [
                'name.required' => $requiredMessage,
                'name.min' => __('Project name must be at least 2 characters.'),
                'name.max' => __('Project name must be 100 characters or fewer.'),
                'name.regex' => __('Project name must include letters, not only numbers or symbols.'),
                'website.required' => $requiredMessage,
                'website.url' => __('Enter a valid website, for example yoursite.com.'),
                'website.max' => __('Website must be 255 characters or fewer.'),
            ],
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

    protected static function normalizeWebsite(string $website): string
    {
        $website = trim($website);

        if ($website === '') {
            return '';
        }

        if (preg_match('#^[a-z][a-z0-9+.-]*://#i', $website) !== 1) {
            $website = 'https://'.ltrim($website, '/');
        }

        return rtrim($website, '/');
    }
}
