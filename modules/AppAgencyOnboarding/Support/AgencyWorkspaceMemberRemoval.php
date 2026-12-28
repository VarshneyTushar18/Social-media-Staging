<?php

namespace Modules\AppAgencyOnboarding\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\AdminUser\Models\Team;
use Modules\AdminUser\Models\User;
use Modules\AppTeams\Models\TeamConversation;

class AgencyWorkspaceMemberRemoval
{
    public function remove(User $agencyOwner, int $memberUserId): User
    {
        $ownerId = (int) $agencyOwner->id;
        $memberUserId = (int) $memberUserId;

        abort_if($memberUserId <= 0 || $memberUserId === $ownerId, 403);

        $projectIds = AgencyWorkspaceDashboard::completedProjectIdsForOwner($ownerId);
        $teamIds = Team::query()
            ->forAgencyWorkspace($ownerId, $projectIds)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        abort_if($teamIds === [], 404);

        abort_unless($this->memberBelongsToWorkspaceTeams($teamIds, $memberUserId), 404);

        $member = User::query()->findOrFail($memberUserId);

        $this->detachFromTeams($teamIds, $memberUserId);
        $this->detachFromTeamConversations($teamIds, $memberUserId);

        if ($member->isTeamProvisionedMember()) {
            $member->delete();

            return $member;
        }

        return $member->fresh() ?? $member;
    }

    public function agencyOwnerCanRemove(User $agencyOwner, int $memberUserId): bool
    {
        if (! AgencyWorkspaceDashboard::usesOwnerLayout($agencyOwner)) {
            return false;
        }

        $ownerId = (int) $agencyOwner->id;
        $memberUserId = (int) $memberUserId;

        if ($memberUserId <= 0 || $memberUserId === $ownerId) {
            return false;
        }

        $projectIds = AgencyWorkspaceDashboard::completedProjectIdsForOwner($ownerId);
        $teamIds = Team::query()
            ->forAgencyWorkspace($ownerId, $projectIds)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($teamIds === []) {
            return false;
        }

        return $this->memberBelongsToWorkspaceTeams($teamIds, $memberUserId);
    }

    /**
     * @param  array<int, int>  $teamIds
     */
    protected function memberBelongsToWorkspaceTeams(array $teamIds, int $memberUserId): bool
    {
        if ($teamIds === [] || ! Schema::hasTable('team_user')) {
            return false;
        }

        return DB::table('team_user')
            ->whereIn('team_id', $teamIds)
            ->where('user_id', $memberUserId)
            ->exists();
    }

    /**
     * @param  array<int, int>  $teamIds
     */
    protected function detachFromTeams(array $teamIds, int $memberUserId): void
    {
        if ($teamIds === [] || ! Schema::hasTable('team_user')) {
            return;
        }

        DB::table('team_user')
            ->whereIn('team_id', $teamIds)
            ->where('user_id', $memberUserId)
            ->delete();
    }

    /**
     * @param  array<int, int>  $teamIds
     */
    protected function detachFromTeamConversations(array $teamIds, int $memberUserId): void
    {
        if ($teamIds === [] || ! Schema::hasTable('team_conversations')) {
            return;
        }

        $conversationIds = TeamConversation::query()
            ->whereIn('team_id', $teamIds)
            ->pluck('id');

        if ($conversationIds->isEmpty() || ! Schema::hasTable('team_conversation_participants')) {
            return;
        }

        DB::table('team_conversation_participants')
            ->whereIn('conversation_id', $conversationIds)
            ->where('user_id', $memberUserId)
            ->delete();
    }
}