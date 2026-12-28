<?php

namespace Modules\AppAgencyOnboarding\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\AppAgencyOnboarding\Http\Middleware\RedirectPreviewAgentRoutes;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;
use Modules\AppAgencyOnboarding\Support\AgencyWorkspaceDashboard;
use Modules\AppAgencyOnboarding\Support\AgentCatalog;
use Modules\AppCredits\Support\CreditQuotaMeter;
use Modules\AppCredits\Support\PortalCreditAccess;

class AppAgencyOnboardingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/config.php', 'modules.appagencyonboarding');
        $this->app->singleton(AgencyOnboarding::class);
    }

    public function boot(): void
    {
        Route::aliasMiddleware('portal.agent.preview', RedirectPreviewAgentRoutes::class);

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'appagencyonboarding');

        register_user_sidebar_section('agents', __('Tools'), 8);
        register_user_sidebar_section('agent-coming-soon', __('Coming soon'), 9);

        foreach ($this->enabledAgentSidebarItems() as $item) {
            register_user_sidebar_item('agents', $item);
        }

        foreach ($this->previewAgentSidebarItems() as $item) {
            register_user_sidebar_item('agent-coming-soon', $item);
        }

        $this->registerPlanPermissions();
        $this->registerOwnerDashboardItems();
    }

    protected function registerOwnerDashboardItems(): void
    {
        register_user_dashboard_item('app-agency-onboarding.welcome', [
            'title' => 'Welcome',
            'view' => 'appagencyonboarding::dashboard.welcome-agency-owner',
            'region' => 'welcome',
            'surfaces' => ['workspace'],
            'order' => 5,
            'data' => fn ($user) => (function () use ($user) {
                $user?->loadMissing(['plan', 'nextPlan']);

                $credits = credit_summary($user);
                $used = (int) ($credits['used'] ?? 0);
                $remaining = $credits['remaining'];
                $unlimited = (bool) ($credits['unlimited'] ?? false);
                $limit = $unlimited ? null : max($used, (int) ($credits['limit'] ?? 0));
                $usagePercent = $unlimited
                    ? 0
                    : ($limit > 0 ? min(100, (int) round(($used / $limit) * 100)) : 0);

                return [
                    'user' => $user,
                    'planName' => $user?->plan?->name ?? __('No plan assigned'),
                    'workspaceCounts' => $user ? AgencyWorkspaceDashboard::workspaceCounts($user) : ['teams' => 0, 'members' => 0, 'projects' => 0],
                    'workspacePlanLimits' => $user ? AgencyWorkspaceDashboard::workspacePlanLimits($user) : ['teams' => 0, 'members_per_team' => 0, 'projects' => -1],
                    'creditMeter' => CreditQuotaMeter::fromSummary($credits),
                    'credits' => [
                        'used' => $used,
                        'remaining' => $remaining,
                        'unlimited' => $unlimited,
                        'limit' => $limit,
                        'usage_percent' => $usagePercent,
                    ],
                    'canViewPortalCredits' => PortalCreditAccess::userCanViewPortalCredits($user)
                        && Route::has('portal.credits'),
                    'portalCreditsUrl' => Route::has('portal.credits') ? route('portal.credits') : null,
                ];
            })(),
            'visible' => fn ($user) => AgencyWorkspaceDashboard::usesOwnerLayout($user),
        ]);

        register_user_dashboard_item('app-agency-onboarding.your-agency', [
            'title' => 'Your agency',
            'view' => 'appagencyonboarding::dashboard.your-agency',
            'region' => 'welcome',
            'surfaces' => ['workspace'],
            'order' => 15,
            'data' => fn ($user) => [
                'directory' => $user ? AgencyWorkspaceDashboard::directory($user) : ['teams' => [], 'projects' => [], 'members' => []],
            ],
            'visible' => fn ($user) => AgencyWorkspaceDashboard::usesOwnerLayout($user),
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function enabledAgentSidebarItems(): array
    {
        $items = [];

        foreach (AgentCatalog::all() as $key => $agent) {
            if (in_array($key, ['social', 'website', 'seo', 'email'], true)) {
                continue;
            }

            $params = (array) ($agent['route_params'] ?? []);
            $routeName = (string) $agent['route'];

            $items[] = [
                'key' => 'agent.'.$key,
                'agent_key' => $key,
                'label' => (string) $agent['label'],
                'route_name' => $routeName,
                'route_params' => $params,
                'route' => Route::has($routeName) ? route($routeName, $params) : url('/portal/agents/'.$key),
                'active_when' => (array) ($agent['sidebar_active_when'] ?? ['portal.agents.placeholder']),
                'icon' => match ($key) {
                    'seo' => 'fa-solid fa-magnifying-glass-chart',
                    'email' => 'fa-solid fa-envelope',
                    'website' => 'fa-solid fa-globe',
                    default => 'fa-solid fa-robot',
                },
                'order' => match ($key) {
                    'website' => 20,
                    'seo' => 30,
                    'email' => 40,
                    default => 50,
                },
                'visible' => fn () => $this->projectHasAgent($key),
            ];
        }

        return $items;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function previewAgentSidebarItems(): array
    {
        $onboarding = app(AgencyOnboarding::class);
        $items = [];

        foreach (AgentCatalog::previewKeys() as $key) {
            $agent = AgentCatalog::get($key);

            if ($agent === null) {
                continue;
            }

            $items[] = [
                'key' => 'agent.preview.'.$key,
                'agent_key' => $key,
                'label' => (string) $agent['label'],
                'icon' => match ($key) {
                    'email' => 'fa-solid fa-envelope',
                    'seo' => 'fa-solid fa-magnifying-glass-chart',
                    'website' => 'fa-solid fa-globe',
                    default => 'fa-solid fa-robot',
                },
                'order' => match ($key) {
                    'email' => 40,
                    default => 50,
                },
                'visible' => fn (): bool => $onboarding->shouldShowAgentNavItem($key),
            ];
        }

        return $items;
    }

    protected function projectHasAgent(string $agentKey): bool
    {
        $user = auth()->user();

        if (! $user || ! app(AgencyOnboarding::class)->isComplete($user)) {
            return false;
        }

        $project = app(AgencyOnboarding::class)->activeProject($user);

        if (! $project) {
            return $agentKey === 'social';
        }

        $enabled = app(AgencyOnboarding::class)->enabledAgentsForProject($user);

        return in_array($agentKey, $enabled, true);
    }

    protected function registerPlanPermissions(): void
    {
        register_plan_permission([
            'key' => 'agency_workspace',
            'label' => __('Agency workspace'),
            'type' => 'config',
            'toggleable' => false,
            'order' => 5,
            'fields' => [
                [
                    'key' => 'max_agents_per_project',
                    'label' => __('Max agents per project'),
                    'type' => 'number',
                    'default' => 4,
                    'description' => __('Display only — all plans can enable every agent.'),
                ],
            ],
        ]);

        foreach ([
            ['key' => 'agent_social', 'label' => __('Social Media agent'), 'order' => 6],
            ['key' => 'agent_seo', 'label' => __('SEO agent'), 'order' => 7],
            ['key' => 'agent_email', 'label' => __('Email Marketing agent'), 'order' => 8],
            ['key' => 'agent_website', 'label' => __('Website Builder agent'), 'order' => 9],
        ] as $permission) {
            register_plan_permission([
                'key' => $permission['key'],
                'label' => $permission['label'],
                'type' => 'toggle',
                'default' => true,
                'order' => $permission['order'],
            ]);
        }
    }
}
