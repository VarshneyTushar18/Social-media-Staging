<?php

namespace Modules\AppSEO\Support;

use Modules\AdminUser\Models\User;
use Modules\AppAgencyOnboarding\Models\AgencyProject;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;
use Modules\AppTeams\Support\TeamWorkspaceAccess;

final class SeoWorkspaceOwner
{
    public static function resolve(?User $user): ?User
    {
        if ($user === null) {
            return null;
        }

        $team = TeamWorkspaceAccess::activeTeam($user);
        if ($team?->owner) {
            return $team->owner;
        }

        return $user;
    }

    public static function activeProject(?User $user): ?AgencyProject
    {
        if ($user === null || ! class_exists(AgencyOnboarding::class)) {
            return null;
        }

        return app(AgencyOnboarding::class)->activeProject($user);
    }
}