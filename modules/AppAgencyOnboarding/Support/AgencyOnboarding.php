<?php

namespace Modules\AppAgencyOnboarding\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Modules\AdminPlans\Models\AdminPlan;
use Modules\AdminUser\Models\User;
use Modules\AppAgencyOnboarding\Models\AgencyProject;
use Modules\AppPayments\Support\UserPlanTransitionService;
use Modules\AppTeams\Support\TeamWorkspaceAccess;

class AgencyOnboarding
{
    public function shouldEnforce(User $user): bool
    {
        if ($user->canAccessAdmin()) {
            return false;
        }

        return true;
    }

    /**
     * Portal sidebar sections (workspace, content-tools) filter by active agent
     * for every user with a completed workspace — including admin and super admin.
     */
    public function shouldFilterPortalNavigationByAgent(?User $user = null): bool
    {
        $user ??= auth()->user();

        if ($user === null || ! $this->isComplete($user)) {
            return false;
        }

        $request = request();

        return $request instanceof Request && $request->routeIs('portal.*');
    }

    public function hasChosenOnboardingPlan(User $user): bool
    {
        if (session('agency_onboarding_plan_chosen', false)) {
            return true;
        }

        if (Schema::hasColumn('users', 'onboarding_plan_chosen_at') && $user->onboarding_plan_chosen_at !== null) {
            return true;
        }

        return $this->latestCompletedProject($user) !== null && $user->hasActivePlan();
    }

    public function completeOnboardingPlanSelection(User $user, int $planId, bool $requireFree = false): void
    {
        $transitions = app(UserPlanTransitionService::class);

        $plan = AdminPlan::query()
            ->whereKey($planId)
            ->where('status', true)
            ->when($requireFree, fn ($query) => $query->where('free_plan', true))
            ->firstOrFail();

        if ((int) $user->plan_id !== (int) $plan->id) {
            $transitions->applyPurchasedPlan($user->loadMissing('plan'), $plan);
        }

        $user->refresh();

        if (! $user->hasActivePlan()) {
            $user->forceFill([
                'plan_id' => $plan->id,
                'plan_started_at' => $user->plan_started_at ?? now(),
                'plan_expires_at' => $user->plan_expires_at,
            ])->save();
            $user->refresh();
        }

        $this->markOnboardingPlanChosen($user);
    }

    public function markOnboardingPlanChosen(User $user): void
    {
        session(['agency_onboarding_plan_chosen' => true]);

        if (! Schema::hasColumn('users', 'onboarding_plan_chosen_at')) {
            return;
        }

        if ($user->onboarding_plan_chosen_at !== null) {
            return;
        }

        $user->forceFill(['onboarding_plan_chosen_at' => now()])->save();
    }

    public function postAuthRedirectPath(User $user): string
    {
        if (! $this->shouldEnforce($user)) {
            if (Route::has('portal.dashboard')) {
                return route('portal.dashboard');
            }

            return route('dashboard');
        }

        if ($user->isTeamProvisionedMember()) {
            $team = TeamWorkspaceAccess::accessibleTeamsForUser($user)->first();

            if ($team) {
                session(['portal_team_id' => (int) $team->id]);
            }

            if (Route::has('portal.dashboard')) {
                return route('portal.dashboard');
            }
        }

        if ($this->isComplete($user)) {
            if (\Illuminate\Support\Facades\Route::has('portal.dashboard')) {
                return route('portal.dashboard');
            }

            $project = $this->activeProject($user);

            if ($project !== null) {
                return route(
                    $this->launchRoute($user, $project),
                    $this->launchRouteParameters($user, $project),
                );
            }

            return route('portal.agents.social.overview');
        }

        return route('portal.onboarding');
    }

    /**
     * Portal destination after switching workspace — never the admin panel.
     */
    public function portalHomeRedirectPath(User $user): string
    {
        if ($user->isTeamProvisionedMember()) {
            $team = TeamWorkspaceAccess::accessibleTeamsForUser($user)->first();

            if ($team) {
                session(['portal_team_id' => (int) $team->id]);
            }

            if (Route::has('portal.dashboard')) {
                return route('portal.dashboard');
            }
        }

        if (! $this->isComplete($user)) {
            return route('portal.onboarding');
        }

        if (\Illuminate\Support\Facades\Route::has('portal.dashboard')) {
            return route('portal.dashboard');
        }

        $project = $this->activeProject($user);

        if ($project !== null) {
            return route(
                $this->launchRoute($user, $project),
                $this->launchRouteParameters($user, $project),
            );
        }

        return route('portal.agents.social.overview');
    }

    public function hasPortalProjectOnboardingAccess(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $this->hasChosenOnboardingPlan($user) && $user->hasActivePlan();
    }

    public function isComplete(User $user): bool
    {
        if ($user->isTeamProvisionedMember()) {
            return TeamWorkspaceAccess::accessibleTeamsForUser($user)->isNotEmpty();
        }

        if ($user->isSuperAdmin()) {
            $this->ensureSuperAdminWorkspace($user);

            return $this->activeProject($user)?->isSetupComplete() ?? false;
        }

        if (! $this->hasChosenOnboardingPlan($user) || ! $user->hasActivePlan()) {
            return false;
        }

        $project = $this->activeProject($user);

        return $project !== null && $project->isSetupComplete();
    }

    public function ensureSuperAdminWorkspace(User $user): void
    {
        if (! $user->isSuperAdmin() || ! Schema::hasTable('agency_projects')) {
            return;
        }

        $this->markOnboardingPlanChosen($user);

        if ($this->isAddingAdditionalProject()) {
            return;
        }

        $selected = $this->projectSelectedByUser($user);

        if ($selected !== null && ! $selected->isSetupComplete()) {
            if ($this->isActivelyOnboardingProject($user, $selected)) {
                return;
            }

            return;
        }

        if ($selected?->isSetupComplete()) {
            return;
        }

        if ($this->latestCompletedProject($user) !== null) {
            return;
        }

        $project = AgencyProject::query()->create([
            'owner_user_id' => $user->id,
            'name' => __('Admin workspace'),
            'monthly_budget' => 'flexible',
            'brand_tone' => 'professional',
            'enabled_agents' => AgentCatalog::liveKeys(),
            'active_agent' => 'social',
            'setup_completed_at' => now(),
        ]);

        $this->setActiveProject($user, $project);
    }

    public function currentStep(User $user): string
    {
        if (! $user->isSuperAdmin() && (! $this->hasChosenOnboardingPlan($user) || ! $user->hasActivePlan())) {
            return 'plan';
        }

        $draft = $this->draftProject($user);

        if ($draft === null) {
            return 'project';
        }

        if (! $draft->isSetupComplete()) {
            return 'setup';
        }

        return 'done';
    }

    public function routeForStep(string $step): string
    {
        return match ($step) {
            'plan' => 'portal.onboarding.plan',
            'project' => 'portal.onboarding.project',
            'setup' => 'portal.onboarding.setup',
            default => 'portal.dashboard',
        };
    }

    /**
     * @return list<string>
     */
    public function mainHubRouteNames(): array
    {
        return [
            'portal.dashboard',
            'portal.dashboard.*',
            'portal.support',
            'portal.support.*',
            'portal.affiliate',
            'portal.affiliate.*',
            'portal.credits',
            'portal.billing',
            'portal.billing.*',
            'portal.packages',
            'portal.packages.*',
            'portal.invoices',
            'portal.invoices.*',
            'portal.teams',
            'portal.teams.*',
            'portal.profile',
            'portal.profile.*',
            'portal.activity',
        ];
    }

    public function isMainHubRequest(?Request $request = null): bool
    {
        $request ??= request();

        return $request instanceof Request && $request->routeIs(...$this->mainHubRouteNames());
    }

    public function activeProject(User $user): ?AgencyProject
    {
        $selected = $this->projectSelectedByUser($user);

        if ($selected === null) {
            return $this->latestCompletedProject($user);
        }

        if ($selected->isSetupComplete()) {
            return $selected;
        }

        if ($this->isActivelyOnboardingProject($user, $selected)) {
            return $selected;
        }

        return $this->latestCompletedProject($user) ?? $selected;
    }

    public function projectSelectedByUser(User $user): ?AgencyProject
    {
        if (! $user->active_agency_project_id || ! Schema::hasTable('agency_projects')) {
            return null;
        }

        return AgencyProject::query()
            ->whereKey($user->active_agency_project_id)
            ->where('owner_user_id', $user->id)
            ->first();
    }

    public function latestCompletedProject(User $user): ?AgencyProject
    {
        if (! Schema::hasTable('agency_projects')) {
            return null;
        }

        return AgencyProject::query()
            ->where('owner_user_id', $user->id)
            ->whereNotNull('setup_completed_at')
            ->latest('setup_completed_at')
            ->first();
    }

    public function isActivelyOnboardingProject(User $user, AgencyProject $project): bool
    {
        if ($this->isAddingAdditionalProject()) {
            return false;
        }

        if (! session('agency_onboarding_project_ready', false)) {
            return false;
        }

        $projectId = (int) ($project->getKey() ?? 0);

        if ($projectId <= 0) {
            return false;
        }

        $sessionProjectId = (int) session('agency_onboarding_active_project_id', 0);
        $draft = session('agency_onboarding_project_draft');
        $draftId = is_array($draft) ? (int) ($draft['id'] ?? 0) : 0;

        return $sessionProjectId === $projectId || $draftId === $projectId;
    }

    public function canSwitchBetweenProjects(User $user): bool
    {
        return $this->hasPortalProjectOnboardingAccess($user);
    }

    public function draftProject(User $user): ?AgencyProject
    {
        if (! Schema::hasTable('agency_projects')) {
            return $this->draftProjectFromSession($user);
        }

        if (session('agency_onboarding_project_ready', false)) {
            $sessionDraft = $this->draftProjectFromSession($user);

            if ($sessionDraft !== null) {
                $sessionProjectId = (int) session('agency_onboarding_active_project_id', 0);

                if ($sessionProjectId > 0) {
                    $project = AgencyProject::query()
                        ->whereKey($sessionProjectId)
                        ->where('owner_user_id', $user->id)
                        ->first();

                    if ($project && ! $project->isSetupComplete()) {
                        return $project;
                    }

                    if ($project?->isSetupComplete()) {
                        $this->clearOnboardingProjectSession();

                        return null;
                    }
                }

                if ($sessionDraft->isSetupComplete()) {
                    $this->clearOnboardingProjectSession();

                    return null;
                }

                return $sessionDraft;
            }
        }

        $sessionProjectId = (int) session('agency_onboarding_active_project_id', 0);

        if ($sessionProjectId > 0) {
            $project = AgencyProject::query()
                ->whereKey($sessionProjectId)
                ->where('owner_user_id', $user->id)
                ->first();

            if ($project && ! $project->isSetupComplete()) {
                return $project;
            }
        }

        $project = AgencyProject::query()
            ->where('owner_user_id', $user->id)
            ->whereNull('setup_completed_at')
            ->whereNotNull('name')
            ->where('name', '!=', '')
            ->latest('id')
            ->first();

        if ($project) {
            return $project;
        }

        if (Schema::hasColumn('users', 'active_agency_project_id') && $user->active_agency_project_id) {
            $project = AgencyProject::query()
                ->whereKey($user->active_agency_project_id)
                ->where('owner_user_id', $user->id)
                ->first();

            if ($project && ! $project->isSetupComplete()) {
                return $project;
            }
        }

        $sessionDraft = $this->draftProjectFromSession($user);

        if ($sessionDraft?->isSetupComplete()) {
            $this->clearOnboardingProjectSession();

            return null;
        }

        return $sessionDraft;
    }

    /**
     * @param  array{name: string, website?: string|null}  $validated
     */
    public function persistProjectFromOnboarding(User $user, array $validated): AgencyProject
    {
        if (! Schema::hasTable('agency_projects')) {
            $project = new AgencyProject([
                'owner_user_id' => $user->id,
                'name' => $validated['name'],
                'website' => $validated['website'] ?? null,
                'active_agent' => 'social',
            ]);

            $this->rememberProjectDraft($user, $project);

            return $project;
        }

        try {
            if ($this->isAddingAdditionalProject()) {
                $project = new AgencyProject([
                    'owner_user_id' => $user->id,
                    'active_agent' => 'social',
                ]);
            } else {
                $project = $this->draftProject($user);

                if ($project?->isSetupComplete()) {
                    $project = null;
                }

                if (! $project) {
                    $project = new AgencyProject([
                        'owner_user_id' => $user->id,
                        'active_agent' => 'social',
                    ]);
                }
            }

            $project->fill([
                'name' => $validated['name'],
                'website' => $validated['website'] ?? null,
            ])->save();

            $project = $project->fresh() ?? $project;

            if (! $this->isAddingAdditionalProject()) {
                $this->setActiveProject($user, $project);
            }

            return $project;
        } catch (\Throwable $exception) {
            report($exception);

            $project = new AgencyProject([
                'owner_user_id' => $user->id,
                'name' => $validated['name'],
                'website' => $validated['website'] ?? null,
                'active_agent' => 'social',
            ]);

            $this->rememberProjectDraft($user, $project);

            return $project;
        }
    }

    public function rememberProjectDraft(User $user, AgencyProject $project): void
    {
        $projectId = $project->getKey();
        $projectId = is_numeric($projectId) && (int) $projectId > 0 ? (int) $projectId : null;

        session([
            'agency_onboarding_active_project_id' => $projectId,
            'agency_onboarding_project_draft' => [
                'id' => $projectId,
                'name' => (string) $project->name,
                'website' => $project->website,
            ],
            'agency_onboarding_project_ready' => true,
        ]);
    }

    /**
     * @param  array{
     *     goals?: string|null,
     *     target_audience?: string|null,
     *     monthly_budget: string,
     *     brand_tone: string,
     *     selected_agents: array<int, string>,
     * }  $validated
     */
    public function completeProjectSetup(User $user, array $validated): AgencyProject
    {
        $project = $this->resolveSetupProject($user);

        if ($project === null || trim((string) ($project->name ?? '')) === '') {
            throw new \RuntimeException(__('Create a project before launching agents.'));
        }

        if (! $project->exists || ! $project->getKey()) {
            $project->owner_user_id = $user->id;
            $project->save();
        }

        $selected = array_values(array_unique(array_intersect(
            $validated['selected_agents'],
            AgentCatalog::liveKeys(),
        )));

        if ($selected === []) {
            throw new \InvalidArgumentException(__('Choose at least one agent.'));
        }

        $max = $this->maxSelectableAgents($user);
        if (count($selected) > $max) {
            throw new \InvalidArgumentException(__('You can select up to :count agents.', ['count' => $max]));
        }

        $activeAgent = in_array('social', $selected, true) ? 'social' : $selected[0];

        $project->forceFill([
            'goals' => $validated['goals'] ?? null,
            'target_audience' => $validated['target_audience'] ?? null,
            'monthly_budget' => $validated['monthly_budget'],
            'brand_tone' => $validated['brand_tone'],
            'enabled_agents' => $selected,
            'active_agent' => $activeAgent,
            'setup_completed_at' => now(),
        ])->save();

        $this->setActiveProject($user, $project);

        $this->markOnboardingPlanChosen($user);
        $this->clearOnboardingProjectSession();
        $this->clearAddingAdditionalProject();

        return $project->fresh() ?? $project;
    }

    public function clearOnboardingProjectSession(): void
    {
        session()->forget([
            'agency_onboarding_project_ready',
            'agency_onboarding_project_draft',
            'agency_onboarding_active_project_id',
        ]);
    }

    public function resolveSetupProject(User $user): ?AgencyProject
    {
        if (session('agency_onboarding_project_ready', false)) {
            $sessionDraft = session('agency_onboarding_project_draft');

            if (is_array($sessionDraft) && trim((string) ($sessionDraft['name'] ?? '')) !== '') {
                $sessionProjectId = (int) ($sessionDraft['id'] ?? session('agency_onboarding_active_project_id', 0));

                if ($sessionProjectId > 0 && Schema::hasTable('agency_projects')) {
                    $project = AgencyProject::query()
                        ->whereKey($sessionProjectId)
                        ->where('owner_user_id', $user->id)
                        ->whereNull('setup_completed_at')
                        ->first();

                    if ($project && trim((string) $project->name) !== '') {
                        return $project;
                    }
                }
            }
        }

        $project = $this->draftProject($user);

        if ($project !== null && trim((string) ($project->name ?? '')) !== '' && ! $project->isSetupComplete()) {
            return $project;
        }

        $sessionDraft = session('agency_onboarding_project_draft');

        if (! is_array($sessionDraft) || trim((string) ($sessionDraft['name'] ?? '')) === '') {
            return null;
        }

        $model = new AgencyProject([
            'owner_user_id' => $user->id,
            'name' => (string) $sessionDraft['name'],
            'website' => $sessionDraft['website'] ?? null,
            'active_agent' => 'social',
        ]);

        if (! empty($sessionDraft['id'])) {
            $model->setAttribute('id', (int) $sessionDraft['id']);
            $model->exists = true;
        }

        return $model;
    }

    public function hasProjectDraftReady(User $user): bool
    {
        $draft = $this->draftProject($user);

        if ($draft === null) {
            if (session('agency_onboarding_project_ready', false)) {
                $this->clearOnboardingProjectSession();
            }

            return false;
        }

        return trim((string) $draft->name) !== '';
    }

    protected function draftProjectFromSession(User $user): ?AgencyProject
    {
        $payload = session('agency_onboarding_project_draft');

        if (! is_array($payload) || trim((string) ($payload['name'] ?? '')) === '') {
            return null;
        }

        $attributes = [
            'owner_user_id' => $user->id,
            'name' => (string) $payload['name'],
            'website' => $payload['website'] ?? null,
            'active_agent' => 'social',
        ];

        $project = new AgencyProject($attributes);

        if (! empty($payload['id']) && Schema::hasTable('agency_projects')) {
            $existing = AgencyProject::query()
                ->whereKey((int) $payload['id'])
                ->where('owner_user_id', $user->id)
                ->first();

            if ($existing) {
                return $existing;
            }
        }

        return $project;
    }

    public function setActiveProject(User $user, AgencyProject $project): void
    {
        if (! $project->isSetupComplete()) {
            $this->rememberProjectDraft($user, $project);
        }

        if (! Schema::hasColumn('users', 'active_agency_project_id')) {
            return;
        }

        try {
            $user->forceFill(['active_agency_project_id' => $project->id])->save();
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    public function canDeleteProject(User $user, AgencyProject $project): bool
    {
        if ((int) $project->owner_user_id !== (int) $user->id) {
            return false;
        }

        if (! Schema::hasTable('agency_projects')) {
            return false;
        }

        $otherCompleteProjects = AgencyProject::query()
            ->where('owner_user_id', $user->id)
            ->whereKeyNot($project->id)
            ->whereNotNull('setup_completed_at')
            ->count();

        return $otherCompleteProjects >= 1;
    }

    /**
     * @return AgencyProject|null Next active project after delete, when one was assigned.
     */
    public function deleteProject(User $user, AgencyProject $project): ?AgencyProject
    {
        abort_unless($this->canDeleteProject($user, $project), 403);

        $projectId = (int) $project->id;
        $wasActive = Schema::hasColumn('users', 'active_agency_project_id')
            && (int) $user->active_agency_project_id === $projectId;

        $nextActive = null;

        DB::transaction(function () use ($user, $project, $projectId, $wasActive, &$nextActive): void {
            if (Schema::hasTable('website_sites') && Schema::hasColumn('website_sites', 'agency_project_id')) {
                DB::table('website_sites')
                    ->where('agency_project_id', $projectId)
                    ->update(['agency_project_id' => null]);
            }

            if (Schema::hasTable('website_audit_runs') && Schema::hasColumn('website_audit_runs', 'agency_project_id')) {
                DB::table('website_audit_runs')
                    ->where('agency_project_id', $projectId)
                    ->update(['agency_project_id' => null]);
            }

            if (Schema::hasTable('seo_pagespeed_runs') && Schema::hasColumn('seo_pagespeed_runs', 'agency_project_id')) {
                DB::table('seo_pagespeed_runs')->where('agency_project_id', $projectId)->delete();
            }

            if (Schema::hasTable('seo_sites') && Schema::hasColumn('seo_sites', 'agency_project_id')) {
                DB::table('seo_sites')->where('agency_project_id', $projectId)->delete();
            }

            $project->delete();

            if ((int) session('agency_onboarding_active_project_id', 0) === $projectId) {
                session()->forget([
                    'agency_onboarding_project_ready',
                    'agency_onboarding_project_draft',
                    'agency_onboarding_active_project_id',
                ]);
            }

            if ($wasActive) {
                $nextActive = AgencyProject::query()
                    ->where('owner_user_id', $user->id)
                    ->whereNotNull('setup_completed_at')
                    ->latest('id')
                    ->first();

                $user = $user->fresh() ?? $user;

                if ($nextActive) {
                    $this->setActiveProject($user, $nextActive);
                } elseif (Schema::hasColumn('users', 'active_agency_project_id')) {
                    $user->forceFill(['active_agency_project_id' => null])->save();
                }
            }
        });

        return $nextActive;
    }

    public function maxSelectableAgents(User $user): int
    {
        return max(1, count(AgentCatalog::liveKeys()));
    }

    /**
     * Agents shown as selectable tiles on the onboarding setup step.
     *
     * @return list<string>
     */
    public function agentsSelectableForSetup(User $user): array
    {
        return AgentCatalog::liveKeys();
    }

    /**
     * @return list<string>
     */
    public function defaultSetupSelectedAgents(): array
    {
        return AgentCatalog::liveKeys();
    }

    public function agentLandingRouteName(string $agentKey, ?User $user = null): string
    {
        $user ??= auth()->user();

        if (
            $agentKey === 'website'
            && $user !== null
            && class_exists(\Modules\AppWebsiteBuilder\Support\WebsiteTeamAccess::class)
        ) {
            $landing = \Modules\AppWebsiteBuilder\Support\WebsiteTeamAccess::landingRouteName($user);

            if ($landing !== null && Route::has($landing)) {
                return $landing;
            }
        }

        return AgentCatalog::primaryRoute($agentKey);
    }

    public function shouldShowAgentNavItem(string $agentKey): bool
    {
        $user = auth()->user();

        if ($user === null || ! $this->isComplete($user)) {
            return false;
        }

        if (AgentCatalog::isPreview($agentKey)) {
            return AgentCatalog::get($agentKey) !== null;
        }

        if (! in_array($agentKey, $this->enabledAgentsForProject($user), true)) {
            return false;
        }

        return TeamWorkspaceAccess::userCanAccessAgent($user, $agentKey);
    }

    /**
     * @return list<string>
     */
    public function resolveSetupSelectedAgents(?AgencyProject $project): array
    {
        $defaults = $this->defaultSetupSelectedAgents();

        if ($project === null) {
            return $defaults;
        }

        $stored = array_values(array_filter((array) $project->enabled_agents));
        $live = array_values(array_intersect($stored, AgentCatalog::liveKeys()));

        return $live !== [] ? array_values(array_intersect($live, $defaults)) : $defaults;
    }

    /**
     * @return list<string>
     */
    public function enabledAgentsForProject(User $user): array
    {
        return $this->applyTeamAgentFilter($user, $this->projectEnabledAgents($user));
    }

    /**
     * @return list<string>
     */
    public function storedEnabledAgentsForProject(?AgencyProject $project): array
    {
        if ($project === null) {
            return ['social'];
        }

        $validKeys = AgentCatalog::liveKeys();
        $enabled = array_values(array_unique(array_intersect(
            array_values(array_filter((array) $project->enabled_agents)),
            $validKeys,
        )));

        return $enabled !== [] ? $enabled : ['social'];
    }

    /**
     * @return list<string>
     */
    public function projectEnabledAgents(User $user): array
    {
        if ($user->isSuperAdmin()) {
            $this->ensureSuperAdminWorkspace($user);
        }

        $workspaceUser = $this->workspaceAgentContextUser($user);

        $project = $this->activeProject($workspaceUser);

        if ($project === null) {
            return $this->defaultSetupSelectedAgents();
        }

        return $this->storedEnabledAgentsForProject($project);
    }

    public function portalUrlAllowedForProject(AgencyProject $project, string $url): bool
    {
        $enabled = $this->storedEnabledAgentsForProject($project);
        $path = (string) parse_url($url, PHP_URL_PATH);

        if ($path === '') {
            return true;
        }

        $agent = null;

        if (preg_match('#/portal/agents/([a-z]+)#', $path, $matches) === 1) {
            $agent = $matches[1];
        } elseif (str_contains($path, '/portal/publishing') || str_contains($path, '/portal/channels')) {
            $agent = 'social';
        }

        if ($agent === null) {
            return true;
        }

        return in_array($agent, $enabled, true);
    }

    public function redirectUrlAfterProjectSwitch(User $user, AgencyProject $project, string $previousUrl): string
    {
        $previous = trim($previousUrl);

        if ($previous === '' || ! $this->portalUrlAllowedForProject($project, $previous)) {
            return $this->portalHomeRedirectPath($user->fresh() ?? $user);
        }

        return $previous;
    }

    /**
     * @param  list<string>  $projectAgents
     * @return list<string>
     */
    protected function applyTeamAgentFilter(User $user, array $projectAgents): array
    {
        $team = TeamWorkspaceAccess::teamForAgentScope($user);

        if (! $team || TeamWorkspaceAccess::userBypassesWorkspaceRestrictions($user, $team)) {
            return $projectAgents;
        }

        $teamAgents = TeamWorkspaceAccess::storedEnabledAgents($team);

        if ($teamAgents === null) {
            return $projectAgents;
        }

        if ($teamAgents === []) {
            return [];
        }

        return array_values(array_intersect($projectAgents, $teamAgents));
    }

    /**
     * @return list<string>
     */
    public function agentsAllowedByPlan(User $user): array
    {
        if ($user->isSuperAdmin() || $user->hasActivePlan()) {
            return array_keys(AgentCatalog::all());
        }

        return ['social'];
    }

    public function canUseAgent(User $user, string $agentKey): bool
    {
        if (AgentCatalog::get($agentKey) === null) {
            return false;
        }

        if (AgentCatalog::isPreview($agentKey)) {
            return false;
        }

        if (! $user->hasActivePlan() && ! $user->isSuperAdmin()) {
            return false;
        }

        return in_array($agentKey, $this->enabledAgentsForProject($user), true);
    }

    public function launchRoute(User $user, AgencyProject $project): string
    {
        if (\Illuminate\Support\Facades\Route::has('portal.dashboard')) {
            return 'portal.dashboard';
        }

        $active = (string) ($project->active_agent ?: 'social');
        $enabled = array_values(array_intersect(
            array_values(array_filter((array) $project->enabled_agents)),
            AgentCatalog::liveKeys(),
        ));

        if ($enabled !== [] && ! in_array($active, $enabled, true)) {
            $active = (string) $enabled[0];
        }

        $routeName = AgentCatalog::primaryRoute($active);

        if (! \Illuminate\Support\Facades\Route::has($routeName)) {
            return 'portal.agents.social.overview';
        }

        return $routeName;
    }

    /**
     * @return array<string, mixed>
     */
    public function launchRouteParameters(User $user, AgencyProject $project): array
    {
        $active = (string) ($project->active_agent ?: 'social');
        $agent = AgentCatalog::get($active);

        return (array) ($agent['route_params'] ?? []);
    }

    public function resolveActiveAgentFromRequest(?Request $request = null): ?string
    {
        $request ??= request();

        if (! $request instanceof Request) {
            return null;
        }

        if ($request->routeIs(
            'portal.agents.social.*',
            'portal.publishing.*',
            'portal.channels',
            'portal.channels.*',
        )) {
            return 'social';
        }

        foreach (['website', 'seo', 'email'] as $agentKey) {
            if ($this->requestMatchesAgent($agentKey, $request)) {
                return $agentKey;
            }
        }

        return null;
    }

    public function requestMatchesAgent(string $agentKey, ?Request $request = null): bool
    {
        $request ??= request();

        if (! $request instanceof Request) {
            return false;
        }

        if ($agentKey === 'social' && $request->routeIs(
            'portal.agents.social.*',
            'portal.publishing.*',
            'portal.channels',
            'portal.channels.*',
        )) {
            return true;
        }

        $prefix = 'portal.agents.'.$agentKey;

        if ($request->routeIs($prefix, $prefix.'.*')) {
            return true;
        }

        return $request->is('portal/agents/'.$agentKey)
            || $request->is('portal/agents/'.$agentKey.'/*');
    }

    public function showsAgentToolChildren(string $agentKey, ?User $user = null): bool
    {
        if ($this->currentAgentContext($user) === $agentKey) {
            return true;
        }

        if ($this->resolveActiveAgentFromRequest() === $agentKey) {
            return true;
        }

        return $this->requestMatchesAgent($agentKey);
    }

    public function currentAgentContext(?User $user = null): string
    {
        $user ??= auth()->user();

        if ($user === null || ! $this->isComplete($user)) {
            return 'social';
        }

        if ($this->isMainHubRequest()) {
            return 'main';
        }

        $fromRequest = $this->resolveActiveAgentFromRequest();

        if ($fromRequest !== null) {
            $enabled = $this->enabledAgentsForProject($user);

            if (in_array($fromRequest, $enabled, true)) {
                return $fromRequest;
            }
        }

        $project = $this->activeProject($user);
        $active = (string) ($project?->active_agent ?: 'social');

        if ($active === 'main') {
            $active = 'social';
        }

        $enabled = $this->enabledAgentsForProject($user);

        if (in_array($active, $enabled, true)) {
            return $active;
        }

        return $enabled[0] ?? 'social';
    }

    /**
     * @return list<string>
     */
    public function sidebarSectionsForActiveAgent(?User $user = null): array
    {
        if ($this->isMainHubRequest()) {
            return AgentCatalog::mainHubSidebarSections();
        }

        $agentKey = $this->currentAgentContext($user);

        if ($agentKey === 'main') {
            $agentKey = 'social';
        }
        $agent = AgentCatalog::get($agentKey);

        $sections = (array) ($agent['sidebar_sections'] ?? ['agents']);

        return array_values(array_filter($sections));
    }

    /**
     * @return \Illuminate\Support\Collection<int, AgencyProject>
     */
    public function projectsForUser(User $user): \Illuminate\Support\Collection
    {
        if (! Schema::hasTable('agency_projects')) {
            return collect();
        }

        return AgencyProject::query()
            ->where('owner_user_id', $user->id)
            ->whereNotNull('setup_completed_at')
            ->orderBy('name')
            ->get();
    }

    /**
     * @return array{project: AgencyProject, projects: \Illuminate\Support\Collection<int, AgencyProject>}|null
     */
    public function sidebarProjectContext(?User $user = null): ?array
    {
        $user ??= auth()->user();

        if ($user === null || ! $this->isComplete($user)) {
            return null;
        }

        if ($user->isTeamProvisionedMember()) {
            $team = TeamWorkspaceAccess::resolveTeam($user, persistSession: true);
            $project = \Modules\AppAgencyOnboarding\Support\AgencyProjectScope::projectForTeam($team);

            if ($project === null) {
                return null;
            }

            return [
                'project' => $project,
                'projects' => collect([$project]),
                'read_only' => true,
            ];
        }

        $project = $this->activeProject($user);

        if ($project === null) {
            return null;
        }

        return [
            'project' => $project,
            'projects' => $this->projectsForUser($user),
            'read_only' => false,
        ];
    }

    /**
     * @return array{
     *     current_key: string,
     *     current: array<string, mixed>,
     *     agents: \Illuminate\Support\Collection<int, array<string, mixed>>
     * }|null
     */
    public function headerAgentSwitcherContext(?User $user = null): ?array
    {
        $user ??= auth()->user();

        if ($user === null || ! $this->isComplete($user) || $this->isMainHubRequest()) {
            return null;
        }

        $currentKey = $this->currentAgentContext($user);

        if ($currentKey === 'main' || ! AgentCatalog::isLive($currentKey)) {
            return null;
        }

        $agents = collect($this->enabledAgentsForProject($user))
            ->filter(fn (string $key): bool => AgentCatalog::isLive($key) && $this->shouldShowAgentNavItem($key))
            ->map(function (string $key): ?array {
                $agent = AgentCatalog::get($key);

                $routeName = $this->agentLandingRouteName($key);

                if ($agent === null || ! Route::has($routeName)) {
                    return null;
                }

                return array_merge($agent, [
                    'key' => $key,
                    'route_name' => $routeName,
                ]);
            })
            ->filter()
            ->values();

        if ($agents->count() <= 1) {
            return null;
        }

        $current = AgentCatalog::get($currentKey);

        if ($current === null) {
            return null;
        }

        return [
            'current_key' => $currentKey,
            'current' => $current,
            'agents' => $agents,
        ];
    }

    public function beginAdditionalProject(User $user): void
    {
        $this->clearOnboardingProjectSession();

        session(['agency_onboarding_adding_project' => true]);
    }

    public function isAddingAdditionalProject(): bool
    {
        return (bool) session('agency_onboarding_adding_project', false);
    }

    public function clearAddingAdditionalProject(): void
    {
        session()->forget('agency_onboarding_adding_project');
    }

    /**
     * @param  list<string>|null  $selectedAgents
     */
    public function finalizeAdditionalProject(User $user, AgencyProject $project, ?array $selectedAgents = null): AgencyProject
    {
        $template = $this->latestCompletedProject($user);
        $validKeys = AgentCatalog::liveKeys();

        if (is_array($selectedAgents) && $selectedAgents !== []) {
            $selected = array_values(array_unique(array_intersect($selectedAgents, $validKeys)));
        } else {
            $selected = is_array($template?->enabled_agents) ? $template->enabled_agents : $validKeys;
            $selected = array_values(array_unique(array_intersect($selected, $validKeys)));
        }

        if ($selected === []) {
            $selected = $validKeys;
        }

        $max = $this->maxSelectableAgents($user);

        if (count($selected) > $max) {
            $selected = array_slice($selected, 0, $max);
        }

        if ($selected === []) {
            $selected = ['social'];
        }

        $activeAgent = in_array('social', $selected, true) ? 'social' : (string) $selected[0];

        $project->forceFill([
            'goals' => (string) ($project->goals ?: $template?->goals ?: ''),
            'target_audience' => (string) ($project->target_audience ?: $template?->target_audience ?: ''),
            'monthly_budget' => (string) ($template?->monthly_budget ?? '1k_5k'),
            'brand_tone' => (string) ($template?->brand_tone ?? 'friendly'),
            'enabled_agents' => $selected,
            'active_agent' => $activeAgent,
            'setup_completed_at' => now(),
        ])->save();

        $project = $project->fresh() ?? $project;

        $this->setActiveProject($user, $project);

        $this->markOnboardingPlanChosen($user);
        $this->clearOnboardingProjectSession();
        session()->forget([
            'agency_onboarding_goals_ai_suggested',
            'agency_onboarding_audience_ai_suggested',
        ]);

        $this->clearAddingAdditionalProject();

        return $project;
    }

    /**
     * Clickable onboarding steps with completion state (while workspace setup is incomplete).
     *
     * @return list<array{
     *     number: int,
     *     key: string,
     *     label: string,
     *     url: string|null,
     *     complete: bool,
     *     current: bool,
     *     summary: string|null,
     * }>
     */
    public function onboardingNavigationSteps(User $user, string $activePage): array
    {
        if ($this->isAddingAdditionalProject()) {
            $project = $this->resolveSetupProject($user);
            $projectNamed = $project !== null && trim((string) ($project->name ?? '')) !== '';

            return [
                [
                    'number' => 1,
                    'key' => 'project',
                    'label' => __('Project'),
                    'url' => route('portal.projects.create'),
                    'complete' => $projectNamed,
                    'current' => $activePage === 'project',
                    'summary' => $projectNamed ? trim((string) $project->name) : null,
                ],
                [
                    'number' => 2,
                    'key' => 'setup',
                    'label' => __('Setup'),
                    'url' => $projectNamed ? route('portal.onboarding.setup') : null,
                    'complete' => $project?->isSetupComplete() ?? false,
                    'current' => $activePage === 'setup',
                    'summary' => null,
                ],
            ];
        }

        $planComplete = $this->hasChosenOnboardingPlan($user) && $user->hasActivePlan();
        $project = $this->resolveSetupProject($user) ?? $this->draftProject($user);
        $projectNamed = $project !== null && trim((string) ($project->name ?? '')) !== '';

        $planSummary = $planComplete ? trim((string) ($user->plan?->name ?? '')) : '';
        if ($planSummary === '') {
            $planSummary = null;
        }

        $projectSummary = $projectNamed ? trim((string) $project->name) : null;

        return [
            [
                'number' => 1,
                'key' => 'plan',
                'label' => __('Plan'),
                'url' => route('portal.onboarding.plan'),
                'complete' => $planComplete,
                'current' => $activePage === 'plan',
                'summary' => $planSummary,
            ],
            [
                'number' => 2,
                'key' => 'project',
                'label' => __('Project'),
                'url' => $planComplete ? route('portal.onboarding.project') : null,
                'complete' => $projectNamed,
                'current' => $activePage === 'project',
                'summary' => $projectSummary,
            ],
            [
                'number' => 3,
                'key' => 'setup',
                'label' => __('Setup'),
                'url' => $projectNamed ? route('portal.onboarding.setup') : null,
                'complete' => $project?->isSetupComplete() ?? false,
                'current' => $activePage === 'setup',
                'summary' => ($project?->isSetupComplete() ?? false) ? __('Complete') : null,
            ],
        ];
    }

    /**
     * @return array{variant: 'full'|'additional', current: int}
     */
    public function stepperForPage(User $user, string $page): array
    {
        if ($this->isAddingAdditionalProject()) {
            return [
                'variant' => 'additional',
                'current' => 1,
            ];
        }

        return [
            'variant' => 'full',
            'current' => match ($page) {
                'plan' => 1,
                'project' => 2,
                'setup' => 3,
                default => 1,
            },
        ];
    }

    public function projectStepBackUrl(User $user): string
    {
        if ($this->isAddingAdditionalProject()) {
            return route('portal.projects.create.cancel');
        }

        return route('portal.onboarding.plan');
    }

    public function shouldShowUserSidebarSection(string $sectionKey, ?User $user = null): bool
    {
        $user ??= auth()->user();

        if ($user === null || ! $this->shouldFilterPortalNavigationByAgent($user)) {
            return true;
        }

        if (! request()->routeIs('portal.*', 'dashboard', 'dashboard.*')) {
            return true;
        }

        if ($sectionKey === 'agent-coming-soon') {
            return $this->isMainHubRequest();
        }

        if ($sectionKey === 'workspace') {
            foreach (['website', 'seo', 'email'] as $agentKey) {
                if (! $this->requestMatchesAgent($agentKey)) {
                    continue;
                }

                $agent = AgentCatalog::get($agentKey);
                $sections = (array) ($agent['sidebar_sections'] ?? []);

                if (in_array('workspace', $sections, true)) {
                    return true;
                }
            }
        }

        return in_array($sectionKey, $this->sidebarSectionsForActiveAgent($user), true);
    }

    public function syncActiveAgentFromRequest(?User $user = null): void
    {
        $user ??= auth()->user();

        if ($user === null || ! $this->isComplete($user)) {
            return;
        }

        $project = $this->activeProject($user);

        if ($project === null) {
            return;
        }

        if ($this->isMainHubRequest()) {
            return;
        }

        $agent = $this->resolveActiveAgentFromRequest();

        if ($agent === null) {
            return;
        }

        if (! in_array($agent, $this->enabledAgentsForProject($user), true)) {
            return;
        }

        if ((string) $project->active_agent === $agent) {
            return;
        }

        $project->forceFill(['active_agent' => $agent])->save();
    }

    public function requestExemptFromOnboarding(Request $request): bool
    {
        if (! $request->user()) {
            return true;
        }

        if ($request->routeIs(
            'portal.onboarding',
            'portal.onboarding.*',
            'portal.onboarding.plan',
            'portal.onboarding.plan.store',
            'portal.onboarding.project',
            'portal.onboarding.project.store',
            'portal.onboarding.setup.store',
            'portal.onboarding.setup',
            'portal.dashboard.tour.complete',
            'portal.projects.switch',
            'portal.projects.update',
            'portal.projects.create',
            'portal.projects.store',
            'portal.projects.create.cancel',
            'portal.packages',
            'payment.*',
            'login',
            'register',
            'logout',
            'password.*',
            'verification.*',
            'two-factor.*',
            'auth.social.*',
        )) {
            return true;
        }

        if ($request->is(
            'livewire/*',
            'logout',
            'up',
        )) {
            return true;
        }

        if ($request->routeIs('dashboard', 'dashboard.*', 'admin.*', 'admin-*', 'settings.*')) {
            return true;
        }

        if ($request->routeIs('websites.published.subdomain', 'websites.published.show')) {
            return true;
        }

        if ($request->is('admin', 'admin/*')) {
            return true;
        }

        $publishPrefix = trim((string) config('modules.appwebsitebuilder.publish_path_prefix', 'sites'), '/');

        if ($publishPrefix !== '' && $request->is($publishPrefix, $publishPrefix.'/*')) {
            return true;
        }

        return false;
    }

    protected function workspaceAgentContextUser(User $user): User
    {
        if (! $user->isTeamProvisionedMember()) {
            return $user;
        }

        $team = TeamWorkspaceAccess::accessibleTeamsForUser($user)->first();

        if ($team?->owner) {
            return $team->owner;
        }

        return $user;
    }
}
