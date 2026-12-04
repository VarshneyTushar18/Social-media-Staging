<?php

namespace Modules\AppWebsiteBuilder\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;
use Modules\AppWebsiteBuilder\Support\WebsiteTeamAccess;

#[Title('Website Builder')]
class WebsiteAgentOverview extends Component
{
    public function mount(): void
    {
        $user = auth()->user();
        WebsiteTeamAccess::ensureWebsiteWorkspaceIsReady($user);

        if (! WebsiteTeamAccess::canAccessFeature($user, 'dashboard')) {
            $landingRoute = WebsiteTeamAccess::landingRouteName($user);

            if ($landingRoute !== null && $landingRoute !== 'portal.agents.website.overview') {
                $this->redirectRoute($landingRoute, navigate: true);

                return;
            }

            abort(403);
        }
    }

    public function render(): View
    {
        $onboarding = app(AgencyOnboarding::class);
        $user = auth()->user();
        $workspaceUser = WebsiteTeamAccess::workspaceUser($user) ?? $user;
        $project = $onboarding->activeProject($workspaceUser);

        if ($project && $project->active_agent !== 'website') {
            $project->forceFill(['active_agent' => 'website'])->save();
        }

        return view('appwebsitebuilder::livewire.website-agent-overview', [
            'project' => $project,
            'dashboardItems' => user_dashboard_items($user, 'main', 'website-overview'),
        ])->layout(theme_view('layouts.app', 'app'), [
            'shellArea' => 'user',
            'hideSidebar' => false,
            'title' => __('Website Builder overview'),
        ]);
    }
}
