<?php

namespace Modules\AppAgencyOnboarding\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;
use Modules\AppAgencyOnboarding\Support\AgencyWorkspaceDashboard;
use Modules\AppAgencyOnboarding\Support\AgencyWorkspaceMemberRemoval;

class RemoveAgencyWorkspaceMemberController
{
    public function __invoke(
        Request $request,
        AgencyOnboarding $onboarding,
        AgencyWorkspaceMemberRemoval $memberRemoval,
    ): RedirectResponse {
        $user = $request->user();

        abort_unless($user !== null && AgencyWorkspaceDashboard::usesOwnerLayout($user) && $onboarding->isComplete($user), 403);

        $validated = $request->validate([
            'member_user_id' => ['required', 'integer', 'min:1'],
        ]);

        $memberUserId = (int) $validated['member_user_id'];

        abort_unless($memberRemoval->agencyOwnerCanRemove($user, $memberUserId), 403);

        $removed = $memberRemoval->remove($user, $memberUserId);
        $removedName = (string) ($removed->name ?: $removed->username);

        if (function_exists('log_activity')) {
            log_activity('agency.workspace.member.remove', 'Removed a member from the agency workspace.', [
                'member_user_id' => $memberUserId,
                'member_email' => $removed->email,
            ]);
        }

        return redirect()
            ->to($onboarding->portalHomeRedirectPath($user))
            ->with('agency_member_removed', $removedName);
    }
}