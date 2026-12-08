<?php

namespace Modules\AppAgencyOnboarding\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\AppAgencyOnboarding\Models\AgencyProject;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;
use Modules\AppTeams\Support\TeamWorkspaceAccess;

class SwitchAgencyProjectController
{
    public function __invoke(Request $request, AgencyOnboarding $onboarding): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user !== null && ! $user->isTeamProvisionedMember() && $onboarding->canSwitchBetweenProjects($user), 403);

        $projectId = (int) $request->input('project_id');

        $project = AgencyProject::query()
            ->where('owner_user_id', $user->id)
            ->whereNotNull('setup_completed_at')
            ->whereKey($projectId)
            ->firstOrFail();

        $user->forceFill(['active_agency_project_id' => $project->id])->save();

        session()->forget([
            'agency_onboarding_project_ready',
            'agency_onboarding_project_draft',
            'agency_onboarding_active_project_id',
        ]);

        $user = $user->fresh();

        TeamWorkspaceAccess::syncSessionTeamWithActiveProject($user);

        $previous = (string) url()->previous();

        return redirect()->to($onboarding->redirectUrlAfterProjectSwitch($user, $project, $previous));
    }
}
