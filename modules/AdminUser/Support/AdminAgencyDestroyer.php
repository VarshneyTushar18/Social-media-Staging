<?php

namespace Modules\AdminUser\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Modules\AdminUser\Models\Agency;
use Modules\AdminUser\Models\Team;
use Modules\AdminUser\Models\User;
use Modules\AppAgencyOnboarding\Models\AgencyProject;
use Modules\AppAgencyOnboarding\Support\AgencyProjectScope;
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

        $ownerUserId = (int) ($owner?->id ?? $agency->owner_user_id);
        $agencyName = $agency->name;
        $agencyId = (int) $agency->id;

        try {
            DB::transaction(function () use ($agency, $owner, $ownerUserId): void {
                if ($ownerUserId > 0) {
                    $this->purgeOwnerWorkspace($ownerUserId);
                }

                $agency->forceDelete();

                if ($owner) {
                    $owner->delete();
                }
            });
        } catch (\Throwable $exception) {
            $projectIds = $ownerUserId > 0 ? $this->projectIdsForOwner($ownerUserId) : [];
            $teamIds = $ownerUserId > 0
                ? $this->teamIdsForAgencyWorkspace($ownerUserId, $projectIds)
                : [];

            Log::error('admin.agencies.delete_failed', [
                'agency_id' => $agencyId,
                'agency_name' => $agencyName,
                'owner_user_id' => $ownerUserId,
                'project_ids' => $projectIds,
                'team_ids' => $teamIds,
                'exception' => $exception->getMessage(),
                'exception_class' => $exception::class,
            ]);

            throw $exception;
        }

        log_activity('admin.agencies.delete', 'Deleted an agency workspace and related data.', [
            'subject_type' => Agency::class,
            'subject_id' => $agencyId,
            'metadata' => [
                'agency' => $agencyName,
                'owner_user_id' => $ownerUserId,
                'username' => $owner?->username,
                'email' => $owner?->email,
            ],
        ]);
    }

    protected function purgeOwnerWorkspace(int $ownerUserId): void
    {
        $projectIds = $this->projectIdsForOwner($ownerUserId);
        $teamIds = $this->teamIdsForAgencyWorkspace($ownerUserId, $projectIds);

        $this->deleteProvisionedTeamMembers($teamIds, $ownerUserId);
        $this->deleteAgencyTeams($teamIds);
        $this->deleteWorkspaceRecords($ownerUserId, $projectIds);
        $this->clearActiveProjectReferences($projectIds);
        $this->deleteAgencyProjects($ownerUserId);
    }

    /**
     * @return array<int, int>
     */
    protected function projectIdsForOwner(int $ownerUserId): array
    {
        if ($ownerUserId <= 0 || ! Schema::hasTable('agency_projects')) {
            return [];
        }

        return AgencyProject::query()
            ->where('owner_user_id', $ownerUserId)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Teams belonging to this agency workspace only (owner or project scope).
     *
     * @return array<int, int>
     */
    protected function teamIdsForAgencyWorkspace(int $ownerUserId, array $projectIds): array
    {
        return $this->teamsForAgencyWorkspaceQuery($ownerUserId, $projectIds)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * @param  array<int, int>  $projectIds
     * @return Builder<Team>
     */
    protected function teamsForAgencyWorkspaceQuery(int $ownerUserId, array $projectIds): Builder
    {
        return Team::query()->forAgencyWorkspace($ownerUserId, $projectIds);
    }

    /**
     * @param  array<int, int>  $teamIds
     */
    protected function deleteAgencyTeams(array $teamIds): void
    {
        if ($teamIds === []) {
            return;
        }

        $teamDeleter = app(OwnedTeamService::class);

        foreach (Team::query()->whereIn('id', $teamIds)->get() as $team) {
            $teamDeleter->delete($team);
        }
    }

    /**
     * @param  array<int, int>  $teamIds
     */
    protected function deleteProvisionedTeamMembers(array $teamIds, int $ownerUserId): void
    {
        if ($teamIds === [] || ! Schema::hasTable('team_user') || ! Schema::hasColumn('users', 'team_provisioned_member')) {
            return;
        }

        $memberIds = DB::table('team_user')
            ->whereIn('team_id', $teamIds)
            ->when($ownerUserId > 0, fn ($query) => $query->where('user_id', '!=', $ownerUserId))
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

        if ($projectIds !== [] && Schema::hasTable('files') && Schema::hasColumn('files', 'agency_project_id')) {
            DB::table('files')->whereIn('agency_project_id', $projectIds)->delete();
        }

        if ($projectIds !== [] && Schema::hasTable('social_accounts') && Schema::hasColumn('social_accounts', 'agency_project_id')) {
            DB::table('social_accounts')->whereIn('agency_project_id', $projectIds)->delete();
        }

        if (Schema::hasTable('social_accounts') && Schema::hasColumn('social_accounts', 'created_by_user_id')) {
            DB::table('social_accounts')->where('created_by_user_id', $ownerUserId)->delete();
        }

        foreach (['publishing_campaigns', 'publishing_labels', 'publishing_captions', 'publishing_watermarks'] as $table) {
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

        if (Schema::hasTable('seo_pagespeed_runs')) {
            if ($projectIds !== [] && Schema::hasColumn('seo_pagespeed_runs', 'agency_project_id')) {
                DB::table('seo_pagespeed_runs')->whereIn('agency_project_id', $projectIds)->delete();
            }

            if (Schema::hasColumn('seo_pagespeed_runs', 'owner_user_id')) {
                DB::table('seo_pagespeed_runs')->where('owner_user_id', $ownerUserId)->delete();
            }

            if (Schema::hasColumn('seo_pagespeed_runs', 'actor_user_id')) {
                DB::table('seo_pagespeed_runs')->where('actor_user_id', $ownerUserId)->delete();
            }
        }

        if (Schema::hasTable('seo_sites')) {
            if ($projectIds !== [] && Schema::hasColumn('seo_sites', 'agency_project_id')) {
                DB::table('seo_sites')->whereIn('agency_project_id', $projectIds)->delete();
            }

            if (Schema::hasColumn('seo_sites', 'owner_user_id')) {
                DB::table('seo_sites')->where('owner_user_id', $ownerUserId)->delete();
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