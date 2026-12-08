<?php

namespace Modules\AppAgencyOnboarding\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\AppAgencyOnboarding\Models\AgencyProject;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;

class DeleteAgencyProjectController
{
    public function __invoke(Request $request, AgencyOnboarding $onboarding): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user !== null && ! $user->isTeamProvisionedMember() && $onboarding->isComplete($user), 403);

        $validated = $request->validate([
            'project_id' => ['required', 'integer', 'min:1'],
        ]);

        $project = AgencyProject::query()
            ->where('owner_user_id', $user->id)
            ->whereKey((int) $validated['project_id'])
            ->firstOrFail();

        abort_unless($onboarding->canDeleteProject($user, $project), 403);

        $deletedName = (string) $project->name;
        $onboarding->deleteProject($user, $project);

        $user = $user->fresh() ?? $user;

        return redirect()
            ->to($onboarding->portalHomeRedirectPath($user))
            ->with('project_deleted', $deletedName);
    }
}