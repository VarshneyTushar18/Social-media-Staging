<?php

namespace Modules\AppTeams\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\AdminUser\Models\Team;
use Modules\AdminUser\Models\User;
use Modules\AppTeams\Models\TeamConversation;
use Modules\AppTeams\Models\TeamInvitation;
use Modules\AppTeams\Models\TeamMessage;
use Modules\AppAgencyOnboarding\Support\AgencyProjectScope;
use Modules\AppTeams\Models\TeamPostComment;
use Modules\AppTeams\Models\TeamPostReview;

class OwnedTeamService
{
    public function ensureDefaultForUser(User $user): Team
    {
        $existing = Team::query()->where('owner_user_id', $user->id)->orderBy('id')->first();

        if ($existing) {
            $this->backfillTeamProjectIfMissing($existing, $user);
            $this->attachOwner($existing, $user);

            return $existing;
        }

        return $this->create($user, $user->name."'s Team", __('Default team for :name', ['name' => $user->name]));
    }

    public function isDefaultOwnedTeam(Team $team): bool
    {
        $ownerId = (int) $team->owner_user_id;

        if ($ownerId <= 0) {
            return false;
        }

        $defaultTeamId = Team::query()
            ->where('owner_user_id', $ownerId)
            ->orderBy('id')
            ->value('id');

        return $defaultTeamId !== null && (int) $team->id === (int) $defaultTeamId;
    }

    public function create(User $user, string $name, ?string $description = null): Team
    {
        $enabledAgents = TeamAgentModuleCatalog::defaultEnabledAgentsForUser($user);
        $moduleAccess = TeamAgentModuleCatalog::moduleAccessForEnabledAgents($user, $enabledAgents);
        $enabledModules = $moduleAccess['registry'];
        $enabledModules[] = 'chat';
        $enabledModules = array_values(array_unique($enabledModules));

        $attributes = [
            'name' => trim($name),
            'slug' => $this->uniqueTeamSlug(Str::slug(trim($name)) ?: $user->username.'-team'),
            'description' => $description !== null && trim($description) !== '' ? trim($description) : null,
            'owner_user_id' => $user->id,
            'enabled_agents' => $enabledAgents,
            'enabled_modules' => $enabledModules,
            'enabled_agent_features' => $moduleAccess['features'],
        ];

        $projectId = AgencyProjectScope::activeProjectId($user)
            ?? AgencyProjectScope::defaultProjectIdForOwner((int) $user->id);

        if (AgencyProjectScope::teamsColumnExists() && $projectId !== null && $projectId > 0) {
            $attributes['agency_project_id'] = $projectId;
        }

        $team = Team::query()->create($attributes);

        $this->attachOwner($team, $user);

        return $team;
    }

    public function ownedTeamCount(User $user): int
    {
        return (int) Team::query()->where('owner_user_id', $user->id)->count();
    }

    public function maxOwnedTeams(User $user): int
    {
        if ($user->isSuperAdmin()) {
            return -1;
        }

        $permissions = is_array($user->plan?->permissions) ? $user->plan->permissions : [];

        if (array_key_exists('max_owned_teams', $permissions)) {
            return (int) $permissions['max_owned_teams'];
        }

        if (! $user->hasPlanFeature('teams')) {
            return 0;
        }

        // Legacy plans saved before max_owned_teams was persisted on the record.
        if (! empty($permissions['agency_workspace'])) {
            return -1;
        }

        $teamMemberCap = (int) ($permissions['max_team_members'] ?? 0);
        if ($teamMemberCap >= 15) {
            return -1;
        }
        if ($teamMemberCap >= 5) {
            return 3;
        }

        return 1;
    }

    public function teamsFeatureEnabled(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if (! $user->hasActivePlan()) {
            return false;
        }

        return $user->hasPlanFeature('teams') || $user->hasPlanFeature('teams_feature');
    }

    public function canCreateMore(User $user): bool
    {
        if ($user->isTeamProvisionedMember()) {
            return false;
        }

        if (! $this->teamsFeatureEnabled($user)) {
            return false;
        }

        $limit = $this->maxOwnedTeams($user);

        if ($limit < 0) {
            return true;
        }

        return $this->ownedTeamCount($user) < $limit;
    }

    public function attachOwner(Team $team, User $user): void
    {
        $team->members()->syncWithoutDetaching([
            $user->id => [
                'role' => 'owner',
                'permissions' => json_encode([
                    'team.manage',
                    'member.manage',
                    'post.approve',
                    'post.publish',
                    'chat.manage',
                ], JSON_UNESCAPED_UNICODE),
            ],
        ]);
    }

    public function delete(Team $team): void
    {
        DB::transaction(function () use ($team): void {
            $conversationIds = TeamConversation::query()
                ->where('team_id', $team->id)
                ->pluck('id');

            if ($conversationIds->isNotEmpty()) {
                TeamMessage::query()->whereIn('conversation_id', $conversationIds)->delete();
                DB::table('team_conversation_participants')->whereIn('conversation_id', $conversationIds)->delete();
                TeamConversation::query()->whereIn('id', $conversationIds)->delete();
            }

            TeamInvitation::query()->where('team_id', $team->id)->delete();
            TeamPostReview::query()->where('team_id', $team->id)->delete();
            TeamPostComment::query()->where('team_id', $team->id)->delete();
            $team->members()->detach();
            $team->delete();
        });
    }

    protected function backfillTeamProjectIfMissing(Team $team, User $user): void
    {
        if (! AgencyProjectScope::teamsColumnExists()) {
            return;
        }

        if ((int) ($team->agency_project_id ?? 0) > 0) {
            return;
        }

        if ($this->isDefaultOwnedTeam($team)) {
            $projectId = AgencyProjectScope::primaryProjectIdForOwner((int) $user->id);
        } else {
            $projectId = AgencyProjectScope::activeProjectId($user)
                ?? AgencyProjectScope::primaryProjectIdForOwner((int) $user->id);
        }

        if ($projectId === null || $projectId <= 0) {
            return;
        }

        $team->forceFill(['agency_project_id' => $projectId])->save();
    }

    protected function uniqueTeamSlug(string $value): string
    {
        $baseSlug = Str::slug($value);
        $slug = $baseSlug !== '' ? $baseSlug : 'team';
        $counter = 2;

        while (Team::query()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}