<?php

namespace Modules\AppSEO\Support;

use Modules\AdminUser\Models\User;
use Modules\AppAgencyOnboarding\Models\AgencyProject;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;

final class SeoSavedSitesAccess
{
    public static function ownerFor(User $actor): User
    {
        return SeoWorkspaceOwner::resolve($actor) ?? $actor;
    }

    public static function activeProject(User $actor): ?AgencyProject
    {
        return app(AgencyOnboarding::class)->activeProject($actor);
    }

    public static function canViewSite(User $actor, int $ownerUserId, ?int $siteProjectId): bool
    {
        $owner = self::ownerFor($actor);

        if ((int) $ownerUserId !== (int) $owner->id) {
            return false;
        }

        $active = self::activeProject($actor);

        if ($siteProjectId === null) {
            return $active === null;
        }

        if ($active !== null && (int) $active->id === (int) $siteProjectId) {
            return true;
        }

        $project = AgencyProject::query()->find($siteProjectId);

        return $project !== null && (int) $project->owner_user_id === (int) $owner->id;
    }
}