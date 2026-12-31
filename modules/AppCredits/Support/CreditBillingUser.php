<?php

namespace Modules\AppCredits\Support;

use Modules\AdminUser\Models\User;
use Modules\AppTeams\Support\TeamWorkspaceAccess;

/**
 * Credits are billed to the team/workspace owner (plan holder), not provisioned members.
 */
final class CreditBillingUser
{
    public static function resolve(?User $actor): ?User
    {
        if ($actor === null) {
            return null;
        }

        $team = TeamWorkspaceAccess::activeTeam($actor);

        return $team?->owner ?? $actor;
    }

    public static function isWorkspaceMember(?User $actor): bool
    {
        if ($actor === null) {
            return false;
        }

        $owner = self::resolve($actor);

        return $owner !== null && (int) $owner->id !== (int) $actor->id;
    }
}