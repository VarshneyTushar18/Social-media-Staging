<?php

namespace Modules\AdminUser\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\AdminUser\Models\Agency;
use Modules\AdminUser\Models\Team;
use Modules\AdminUser\Models\User;
use Modules\AppAgencyOnboarding\Models\AgencyProject;
use Modules\AppTeams\Support\OwnedTeamService;

class AdminAgencyDestroyer
{
    public function destroy(Agency $agency, User $actor): void
    {
        $owner = $agency->owner;

        if ($owner && (int) $actor->id === (int) $owner->id) {
            throw new \RuntimeException(__('You cannot delete the agency while signed in as its owner.'));
        }

        if (! $actor->isSuperAdmin()) {
            throw new \RuntimeException(__('Only a super admin can delete an agency workspace.'));
        }

        $agencyName = $agency->name;
        $ownerMetadata = $owner ? [
            'username' => $owner->username,
            'email' => $owner->email,
            'agency' => $agencyName,
        ] : ['agency' => $agencyName];

        DB::transaction(function () use ($agency, $owner): void {
            if ($owner) {
                $this->purgeOwnerWorkspace((int) $owner->id);
            }

            $agency->delete();

            if ($owner) {
                $owner->delete();
            }
        });

        log_activity('admin.agencies.delete', 'Deleted an agency workspace and related data.', [
            'metadata' => $ownerMetadata,
        ]);
    }

    protected function purgeOwnerWorkspace(int $ownerUserId): void
    {
        $projectIds = $this->projectIdsForOwner($ownerUserId);

        $this->deleteProvisionedTeamMembers($ownerUserId);
        $this->deleteOwnedTeams($ownerUserId);
        $this->deleteWorkspaceRecords($ownerUserId, $projectIds);
        $this->deleteAgencyProjects($ownerUserId);
        $this->clearActiveProjectReferences($projectIds);
    }

    /**
     * @return array<int, int>
     */
    protected function projectIdsForOwner(int $ownerUserId): array
    {
        if (! Schema::hasTable('agency_projects')) {
            return [];
        }

        return AgencyProject::query()
            ->where('owner_user_id', $ownerUserId)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    protected function deleteOwnedTeams(int $ownerUserId): void
    {
        $teams = Team::query()->where('owner_user_id', $ownerUserId)->get();
        $teamDeleter = app(OwnedTeamService::class);

        foreach ($teams as $team) {
            $teamDeleter->delete($team);
        }
    }

    protected function deleteProvisionedTeamMembers(int $ownerUserId): void
    {
        if (! Schema::hasTable('team_user') || ! Schema::hasColumn('users', 'team_provisioned_member')) {
            return;
        }

        $teamIds = Team::query()->where('owner_user_id', $ownerUserId)->pluck('id');

        if ($teamIds->isEmpty()) {
            return;
        }

        $memberIds = DB::table('team_user')
            ->whereIn('team_id', $teamIds)
            ->where('user_id', '!=', $ownerUserId)
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($memberIds->isEmpty()) {
            return;
        }

        User::query()
            ->whereIn('id', $memberIds)
            ->where('team_provisioned_member', true)
            ->each(fn (User $user) => $user->delete());
    }

    /**
     * @param  array<int, int>  $projectIds
     */
    protected function deleteWorkspaceRecords(int $ownerUserId, array $projectIds): void
    {
        if ($projectIds !== [] && Schema::hasTable('posts') && Schema::hasColumn('posts', 'agency_project_id')) {
            DB::table('posts')->whereIn('agency_project_id', $projectIds)->delete();
        }

        if (Schema::hasTable('posts')) {
            DB::table('posts')->where('user_id', $ownerUserId)->delete();
        }

        if ($projectIds !== [] && Schema::hasTable('social_accounts') && Schema::hasColumn('social_accounts', 'agency_project_id')) {
            DB::table('social_accounts')->whereIn('agency_project_id', $projectIds)->delete();
        }

        if (Schema::hasTable('social_accounts') && Schema::hasColumn('social_accounts', 'created_by_user_id')) {
            DB::table('social_accounts')->where('created_by_user_id', $ownerUserId)->delete();
        }

        foreach (['publishing_campaigns', 'publishing_labels'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            if ($projectIds !== [] && Schema::hasColumn($table, 'agency_project_id')) {
                DB::table($table)->whereIn('agency_project_id', $projectIds)->delete();
            }

            if (Schema::hasColumn($table, 'owner_user_id')) {
                DB::table($table)->where('owner_user_id', $ownerUserId)->delete();
            }
        }

        if (Schema::hasTable('website_sites')) {
            if ($projectIds !== [] && Schema::hasColumn('website_sites', 'agency_project_id')) {
                DB::table('website_sites')->whereIn('agency_project_id', $projectIds)->delete();
            }

            if (Schema::hasColumn('website_sites', 'owner_user_id')) {
                DB::table('website_sites')->where('owner_user_id', $ownerUserId)->delete();
            }
        }

        if (Schema::hasTable('website_audit_runs')) {
            if ($projectIds !== [] && Schema::hasColumn('website_audit_runs', 'agency_project_id')) {
                DB::table('website_audit_runs')->whereIn('agency_project_id', $projectIds)->delete();
            }

            if (Schema::hasColumn('website_audit_runs', 'owner_user_id')) {
                DB::table('website_audit_runs')->where('owner_user_id', $ownerUserId)->delete();
            }
        }
    }

    protected function deleteAgencyProjects(int $ownerUserId): void
    {
        if (! Schema::hasTable('agency_projects')) {
            return;
        }

        AgencyProject::query()->where('owner_user_id', $ownerUserId)->delete();
    }

    /**
     * @param  array<int, int>  $projectIds
     */
    protected function clearActiveProjectReferences(array $projectIds): void
    {
        if ($projectIds === [] || ! Schema::hasColumn('users', 'active_agency_project_id')) {
            return;
        }

        User::query()
            ->whereIn('active_agency_project_id', $projectIds)
            ->update(['active_agency_project_id' => null]);
    }
}