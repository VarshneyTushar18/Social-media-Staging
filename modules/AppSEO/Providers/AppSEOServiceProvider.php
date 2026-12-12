<?php

namespace Modules\AppSEO\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;
use Modules\AdminCrons\Support\SystemCronRegistry;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;
use Modules\AppAgencyOnboarding\Support\AgentCatalog;
use Modules\AppSEO\Console\Commands\RecheckSeoSitesCommand;

class AppSEOServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/config.php', 'modules.appseo');
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'appseo');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        if ($this->app->runningInConsole()) {
            $this->commands([RecheckSeoSitesCommand::class]);
            $this->app->booted(function (): void {
                $this->app->make(Schedule::class)
                    ->command('seo:recheck-sites')
                    ->weekly()
                    ->sundays()
                    ->at('06:00')
                    ->timezone(config('app.timezone', 'UTC'))
                    ->withoutOverlapping();
            });
        }

        $this->app->afterResolving(SystemCronRegistry::class, function (SystemCronRegistry $registry): void {
            $registry->register([
                'key' => 'seo-recheck-sites',
                'name' => __('SEO saved-site re-check'),
                'icon' => 'fa-solid fa-globe',
                'description' => __('Weekly non-AI health checks for saved SEO sites. Uses the monthly non-AI audit allowance.'),
                'command' => 'seo:recheck-sites',
                'recommended' => false,
            ]);
        });

        register_plan_permission([
            'key' => 'seo_limits',
            'label' => __('SEO audit limits'),
            'type' => 'config',
            'order' => 185,
            'fields' => [
                [
                    'key' => 'seo_ai_runs_per_month',
                    'label' => __('AI SEO runs / calendar month'),
                    'type' => 'number',
                    'default' => 10,
                    'description' => __('Counts successful billable AI SEO runs for the workspace owner. -1 = unlimited. Applies even when credits are unlimited.'),
                ],
                [
                    'key' => 'seo_audits_per_month',
                    'label' => __('Non-AI audits / calendar month'),
                    'type' => 'number',
                    'default' => 30,
                    'description' => __('Persisted technical audits without AI. Cache hits are free and not counted. -1 = unlimited.'),
                ],
                [
                    'key' => 'seo_audit_pages_per_run',
                    'label' => __('Pages per audit run'),
                    'type' => 'number',
                    'default' => 1,
                    'description' => __('Reserved for multi-page crawls (v1 enforces 1 URL).'),
                ],
                [
                    'key' => 'seo_sites_max',
                    'label' => __('Saved SEO sites / project'),
                    'type' => 'number',
                    'default' => 1,
                    'description' => __('Maximum saved monitoring URLs per project. Missing values use the free default (1). Never unlimited.'),
                ],
            ],
        ]);

        register_credit_action([
            'key' => 'seo_health_check_ai',
            'label' => __('SEO health check (AI interpret)'),
            'default_cost' => 1,
            'order' => 45,
            'description' => __('Credits charged after a successful AI interpretation of an SEO audit.'),
        ]);

        if (! class_exists(AgencyOnboarding::class)) {
            return;
        }

        register_user_sidebar_item('agents', [
            'label' => __('SEO'),
            'key' => 'agent.seo',
            'agent_key' => 'seo',
            'route_name' => AgentCatalog::primaryRoute('seo'),
            'active_when' => ['portal.agents.seo.*'],
            'icon' => 'fa-solid fa-magnifying-glass-chart',
            'order' => 30,
            'visible' => fn (): bool => app(AgencyOnboarding::class)->shouldShowAgentNavItem('seo'),
            'children' => $this->seoChildren(),
        ]);

        register_user_sidebar_item('workspace', [
            'label' => __('Health check'),
            'key' => 'seo.workspace.health-check',
            'route_name' => 'portal.agents.seo.dashboard',
            'active_when' => ['portal.agents.seo.dashboard'],
            'icon' => 'fa-solid fa-heart-pulse',
            'order' => 5,
            'agent_contexts' => ['seo'],
            'visible' => fn (): bool => AgentCatalog::isLive('seo')
                && in_array('seo', app(AgencyOnboarding::class)->enabledAgentsForProject(auth()->user()), true),
        ]);

        register_user_sidebar_item('workspace', [
            'label' => __('PageSpeed Insights'),
            'key' => 'seo.workspace.pagespeed',
            'route_name' => 'portal.agents.seo.pagespeed',
            'active_when' => ['portal.agents.seo.pagespeed'],
            'icon' => 'fa-solid fa-gauge-high',
            'order' => 6,
            'agent_contexts' => ['seo'],
            'visible' => fn (): bool => AgentCatalog::isLive('seo')
                && in_array('seo', app(AgencyOnboarding::class)->enabledAgentsForProject(auth()->user()), true),
        ]);

        register_user_sidebar_item('workspace', [
            'label' => __('Sites'),
            'key' => 'seo.workspace.sites',
            'route_name' => 'portal.agents.seo.sites',
            'active_when' => ['portal.agents.seo.sites', 'portal.agents.seo.sites.show'],
            'icon' => 'fa-solid fa-globe',
            'order' => 7,
            'agent_contexts' => ['seo'],
            'visible' => fn (): bool => AgentCatalog::isLive('seo')
                && in_array('seo', app(AgencyOnboarding::class)->enabledAgentsForProject(auth()->user()), true),
        ]);

    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function seoChildren(): array
    {
        $onboarding = app(AgencyOnboarding::class);

        return array_map(function (array $item) use ($onboarding): array {
            $item['visible'] = fn (): bool => $onboarding->currentAgentContext() === 'seo';

            return $item;
        }, [
            [
                'label' => __('Overview'),
                'route_name' => 'portal.agents.seo.overview',
                'active_when' => ['portal.agents.seo.overview'],
                'order' => 10,
            ],
            [
                'label' => __('Sites'),
                'route_name' => 'portal.agents.seo.sites',
                'active_when' => ['portal.agents.seo.sites', 'portal.agents.seo.sites.show'],
                'order' => 20,
            ],
        ]);
    }
}
