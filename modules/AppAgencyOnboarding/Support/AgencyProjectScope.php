<?php

namespace Modules\AppAgencyOnboarding\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;
use Modules\AdminUser\Models\Team;
use Modules\AdminUser\Models\User;
use Modules\AppAgencyOnboarding\Models\AgencyProject;
use Modules\AppTeams\Support\TeamWorkspaceAccess;

class AgencyProjectScope
{
    protected static ?bool $accountsColumnExists = null;

    protected static ?bool $postsColumnExists = null;

    protected static ?bool $filesColumnExists = null;

    public static function socialAccountsColumnExists(): bool
    {
        return self::$accountsColumnExists ??= Schema::hasTable('social_accounts')
            && Schema::hasColumn('social_accounts', 'agency_project_id');
    }

    public static function postsColumnExists(): bool
    {
        return self::$postsColumnExists ??= Schema::hasTable('posts')
            && Schema::hasColumn('posts', 'agency_project_id');
    }

    public static function campaignsColumnExists(): bool
    {
        return Schema::hasTable('publishing_campaigns')
            && Schema::hasColumn('publishing_campaigns', 'agency_project_id');
    }

    public static function labelsColumnExists(): bool
    {
        return Schema::hasTable('publishing_labels')
            && Schema::hasColumn('publishing_labels', 'agency_project_id');
    }

    public static function filesColumnExists(): bool
    {
        return self::$filesColumnExists ??= Schema::hasTable('files')
            && Schema::hasColumn('files', 'agency_project_id');
    }

    public static function teamsColumnExists(): bool
    {
        return Schema::hasTable('teams')
            && Schema::hasColumn('teams', 'agency_project_id');
    }

    public static function activeProjectId(?User $user): ?int
    {
        if ($user === null) {
            return null;
        }

        if ($user->isTeamProvisionedMember()) {
            $team = TeamWorkspaceAccess::resolveTeam($user);

            $teamProjectId = self::projectIdForTeam($team);

            if ($teamProjectId !== null && $teamProjectId > 0) {
                return $teamProjectId;
            }
        }

        $onboarding = app(AgencyOnboarding::class);
        $project = $onboarding->activeProject($user);

        return $project?->id ? (int) $project->id : null;
    }

    public static function projectIdForTeam(?Team $team): ?int
    {
        if ($team === null) {
            return null;
        }

        $explicit = self::explicitProjectIdForTeam($team);

        if ($explicit !== null) {
            return $explicit;
        }

        $ownerId = (int) $team->owner_user_id;

        return $ownerId > 0 ? self::primaryProjectIdForOwner($ownerId) : null;
    }

    public static function explicitProjectIdForTeam(?Team $team): ?int
    {
        if ($team === null || ! self::teamsColumnExists()) {
            return null;
        }

        $projectId = (int) ($team->agency_project_id ?? 0);

        return $projectId > 0 ? $projectId : null;
    }

    /**
     * The owner's first completed workspace (stable; does not follow the active project switcher).
     */
    public static function primaryProjectIdForOwner(int $ownerUserId): ?int
    {
        if ($ownerUserId <= 0 || ! Schema::hasTable('agency_projects')) {
            return null;
        }

        $first = AgencyProject::query()
            ->where('owner_user_id', $ownerUserId)
            ->whereNotNull('setup_completed_at')
            ->orderBy('id')
            ->value('id');

        return $first ? (int) $first : null;
    }

    public static function projectForTeam(?Team $team): ?AgencyProject
    {
        if ($team === null) {
            return null;
        }

        $projectId = self::projectIdForTeam($team);

        if ($projectId === null || $projectId <= 0) {
            return null;
        }

        return AgencyProject::query()
            ->where('owner_user_id', (int) $team->owner_user_id)
            ->whereKey($projectId)
            ->first();
    }

    /**
     * Active agency project id used when listing owned teams (workspace project switcher).
     */
    public static function activeProjectIdForOwnedTeams(?User $owner): ?int
    {
        if ($owner === null || $owner->isTeamProvisionedMember()) {
            return null;
        }

        $onboarding = app(AgencyOnboarding::class);
        $project = $onboarding->activeProject($owner);

        return $project?->id ? (int) $project->id : null;
    }

    /**
     * @return array{agency_project_id: int}|array{}
     */
    public static function attributesForNewRecord(?User $user): array
    {
        $projectId = self::activeProjectId($user);

        return $projectId !== null && $projectId > 0
            ? ['agency_project_id' => $projectId]
            : [];
    }

    /**
     * Unique match keys for social account upserts (OAuth reconnect per project).
     *
     * @param  array<string, mixed>  $keys
     * @return array<string, mixed>
     */
    public static function socialAccountMatchKeys(int $ownerUserId, array $keys, ?User $actingUser = null): array
    {
        $match = array_merge($keys, ['created_by_user_id' => $ownerUserId]);

        if (! self::socialAccountsColumnExists()) {
            return $match;
        }

        $projectId = self::activeProjectId($actingUser ?? auth()->user());

        if ($projectId !== null && $projectId > 0) {
            $match['agency_project_id'] = $projectId;
        }

        return $match;
    }

    public static function constrainSocialAccounts(Builder $query, ?User $actingUser = null): Builder
    {
        if (! self::socialAccountsColumnExists()) {
            return $query;
        }

        $actingUser ??= auth()->user();
        $projectId = self::activeProjectId($actingUser);

        if ($projectId === null || $projectId <= 0) {
            return $query->whereNull($query->qualifyColumn('agency_project_id'));
        }

        return $query->where($query->qualifyColumn('agency_project_id'), $projectId);
    }

    public static function constrainPosts(Builder $query, ?User $actingUser = null): Builder
    {
        if (! self::postsColumnExists()) {
            return $query;
        }

        $actingUser ??= auth()->user();

        if ($actingUser === null) {
            return $query;
        }

        $projectId = self::activeProjectId($actingUser);

        if ($projectId === null || $projectId <= 0) {
            return $query->whereNull($query->qualifyColumn('agency_project_id'));
        }

        return $query->where($query->qualifyColumn('agency_project_id'), $projectId);
    }

    public static function constrainPublishingCampaigns(Builder $query, ?User $actingUser = null): Builder
    {
        if (! self::campaignsColumnExists()) {
            return $query;
        }

        $actingUser ??= auth()->user();

        if ($actingUser === null) {
            return $query;
        }

        $projectId = self::activeProjectId($actingUser);

        if ($projectId === null || $projectId <= 0) {
            return $query->whereNull($query->qualifyColumn('agency_project_id'));
        }

        return $query->where($query->qualifyColumn('agency_project_id'), $projectId);
    }

    public static function constrainPublishingLabels(Builder $query, ?User $actingUser = null): Builder
    {
        if (! self::labelsColumnExists()) {
            return $query;
        }

        $actingUser ??= auth()->user();

        if ($actingUser === null) {
            return $query;
        }

        $projectId = self::activeProjectId($actingUser);

        if ($projectId === null || $projectId <= 0) {
            return $query->whereNull($query->qualifyColumn('agency_project_id'));
        }

        return $query->where($query->qualifyColumn('agency_project_id'), $projectId);
    }

    public static function constrainFiles(Builder $query, ?User $actingUser = null): Builder
    {
        if (! self::filesColumnExists()) {
            return $query;
        }

        $actingUser ??= auth()->user();

        if ($actingUser === null) {
            return $query;
        }

        $workspaceOwnerId = TeamWorkspaceAccess::workspaceOwnerUserId($actingUser);

        if (
            ! $actingUser->isTeamProvisionedMember()
            && (int) $actingUser->id === (int) $workspaceOwnerId
        ) {
            return $query;
        }

        $projectId = self::activeProjectId($actingUser);

        if ($projectId === null || $projectId <= 0) {
            return $query->whereNull($query->qualifyColumn('agency_project_id'));
        }

        return $query->where($query->qualifyColumn('agency_project_id'), $projectId);
    }

    public static function projectIdForAccount(?object $account): ?int
    {
        if ($account === null || ! self::postsColumnExists()) {
            return null;
        }

        $projectId = (int) ($account->agency_project_id ?? 0);

        return $projectId > 0 ? $projectId : null;
    }

    /**
     * @return array{agency_project_id: int}|array{}
     */
    public static function attributesForPostFromAccount(?object $account, ?User $actingUser = null): array
    {
        $fromAccount = self::projectIdForAccount($account);

        if ($fromAccount !== null) {
            return ['agency_project_id' => $fromAccount];
        }

        return self::attributesForNewRecord($actingUser ?? auth()->user());
    }

    public static function defaultProjectIdForOwner(int $ownerUserId): ?int
    {
        if (! Schema::hasTable('agency_projects')) {
            return null;
        }

        $user = User::query()->find($ownerUserId);

        if ($user && $user->active_agency_project_id) {
            $active = AgencyProject::query()
                ->where('owner_user_id', $ownerUserId)
                ->whereKey((int) $user->active_agency_project_id)
                ->whereNotNull('setup_completed_at')
                ->value('id');

            if ($active) {
                return (int) $active;
            }
        }

        $first = AgencyProject::query()
            ->where('owner_user_id', $ownerUserId)
            ->whereNotNull('setup_completed_at')
            ->orderBy('id')
            ->value('id');

        return $first ? (int) $first : null;
    }
}