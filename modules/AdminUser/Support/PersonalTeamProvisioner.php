<?php

namespace Modules\AdminUser\Support;

use Modules\AdminUser\Models\Team;
use Modules\AdminUser\Models\User;
use Modules\AppTeams\Support\OwnedTeamService;

class PersonalTeamProvisioner
{
    public function __construct(
        protected OwnedTeamService $ownedTeams,
    ) {}

    public function ensureForUser(User $user): Team
    {
        if ($user->isTeamProvisionedMember()) {
            $memberTeam = \Modules\AppTeams\Support\TeamWorkspaceAccess::accessibleTeamsForUser($user)->first();

            if ($memberTeam) {
                return $memberTeam;
            }
        }

        return $this->ownedTeams->ensureDefaultForUser($user);
    }
}
