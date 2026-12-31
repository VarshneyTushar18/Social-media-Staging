<?php

namespace Modules\AppWebsiteBuilder\Support;

use Modules\AdminUser\Models\User;
use Modules\AppAgencyOnboarding\Models\AgencyProject;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;
use Modules\AppAgencyOnboarding\Support\AgencyProjectScope;
use Modules\AppTeams\Support\TeamWorkspaceAccess;
use Modules\AppWebsiteBuilder\Models\WebsiteSite;

class WebsiteSiteAccess
{
    /**
     * User id used when listing sites for the active agency project (workspace owner).
     */
    public static function siteOwnerUserId(?User $user): int
    {
        return TeamWorkspaceAccess::workspaceOwnerUserId($user);
    }

    public static function activeAgencyProject(?User $user): ?AgencyProject
    {
        if (! $user) {
            return null;
        }

        $team = TeamWorkspaceAccess::activeTeam($user);

        if ($team !== null && (int) $team->owner_user_id !== (int) $user->id) {
            $teamProject = AgencyProjectScope::projectForTeam($team);

            if ($teamProject !== null) {
                return $teamProject;
            }
        }

        if ($user->isTeamProvisionedMember()) {
            return AgencyProjectScope::projectForTeam(TeamWorkspaceAccess::resolveTeam($user));
        }

        return app(AgencyOnboarding::class)->activeProject($user);
    }

    /**
     * @return list<int>
     */
    public static function siteOwnerUserIdsForListing(?User $user): array
    {
        if (! $user) {
            return [];
        }

        return array_values(array_unique([
            self::siteOwnerUserId($user),
            (int) $user->id,
        ]));
    }

    public static function userCanAccessSite(?User $user, WebsiteSite $site): bool
    {
        if (! $user) {
            return false;
        }

        $onboarding = app(AgencyOnboarding::class);

        if (! $onboarding->isComplete($user) || ! WebsiteTeamAccess::userHasWebsiteAgent($user)) {
            return false;
        }

        if (! self::userMayAccessSiteOwner($user, $site)) {
            return false;
        }

        if ($site->agency_project_id === null) {
            return true;
        }

        return self::resolveSiteProject($user, $site) !== null;
    }

    public static function assertCanAccessSite(?User $user, WebsiteSite $site): void
    {
        abort_unless($user, 403);

        $onboarding = app(AgencyOnboarding::class);

        abort_unless($onboarding->isComplete($user), 403);
        abort_unless(in_array('website', $onboarding->enabledAgentsForProject($user), true), 403);
        abort_unless(self::userMayAccessSiteOwner($user, $site), 403);

        if ($site->agency_project_id === null) {
            return;
        }

        $project = self::resolveSiteProject($user, $site);

        abort_unless($project !== null, 403);

        if ((int) $user->id === self::siteOwnerUserId($user)) {
            $active = $onboarding->activeProject($user);

            if ($active === null || (int) $active->id !== (int) $project->id) {
                $onboarding->setActiveProject($user, $project);
            }
        }
    }

    protected static function userMayAccessSiteOwner(User $user, WebsiteSite $site): bool
    {
        $allowedOwnerIds = array_unique([
            (int) $user->id,
            self::siteOwnerUserId($user),
        ]);

        return in_array((int) $site->owner_user_id, $allowedOwnerIds, true);
    }

    protected static function resolveSiteProject(User $user, WebsiteSite $site): ?AgencyProject
    {
        $workspaceOwnerId = self::siteOwnerUserId($user);

        $siteProject = AgencyProject::query()
            ->whereKey($site->agency_project_id)
            ->where('owner_user_id', $workspaceOwnerId)
            ->whereNotNull('setup_completed_at')
            ->first();

        if (! $siteProject) {
            return null;
        }

        $onboarding = app(AgencyOnboarding::class);
        $enabled = $onboarding->enabledAgentsForProject($user);

        if (! in_array('website', $enabled, true)) {
            return null;
        }

        $active = $onboarding->activeProject($user);

        if ($active && (int) $active->id === (int) $siteProject->id) {
            return $siteProject;
        }

        return $siteProject;
    }
}