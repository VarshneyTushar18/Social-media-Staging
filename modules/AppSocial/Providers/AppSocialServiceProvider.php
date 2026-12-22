<?php

namespace Modules\AppSocial\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;
use Modules\AppAgencyOnboarding\Support\AgentCatalog;

class AppSocialServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/config.php', 'modules.appsocial');
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'appsocial');

        if (! class_exists(AgencyOnboarding::class)) {
            return;
        }

        register_user_sidebar_item('agents', [
            'label' => __('Social Media'),
            'key' => 'agent.social',
            'agent_key' => 'social',
            'route_name' => 'portal.agents.social.overview',
            'active_when' => ['portal.agents.social.*', 'portal.publishing.*', 'portal.channels', 'portal.channels.*'],
            'icon' => 'fa-solid fa-share-nodes',
            'order' => 10,
            'visible' => fn (): bool => $this->projectHasSocialAgent(),
            'children_resolver' => fn (): array => $this->socialChildren(),
        ]);
    }

    protected function projectHasSocialAgent(): bool
    {
        $user = auth()->user();

        if (! $user || ! app(AgencyOnboarding::class)->isComplete($user)) {
            return false;
        }

        $project = app(AgencyOnboarding::class)->activeProject($user);

        if (! $project) {
            return true;
        }

        $enabled = app(AgencyOnboarding::class)->enabledAgentsForProject($user);

        return in_array('social', $enabled, true);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function socialChildren(): array
    {
        if (! Route::has('portal.agents.social.overview')) {
            return [];
        }

        $onboarding = app(AgencyOnboarding::class);

        return [
            [
                'label' => __('Overview'),
                'route_name' => 'portal.agents.social.overview',
                'active_when' => ['portal.agents.social.overview'],
                'order' => 10,
                'visible' => fn (): bool => $onboarding->showsAgentToolChildren('social'),
            ],
        ];
    }
}
