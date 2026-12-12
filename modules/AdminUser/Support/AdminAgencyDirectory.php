<?php

namespace Modules\AdminUser\Support;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\AdminUser\Models\Agency;
use Modules\AdminUser\Models\Team;
use Modules\AdminUser\Models\User;
use Modules\AppAgencyOnboarding\Models\AgencyProject;

class AdminAgencyDirectory
{
    public function syncMissingFromProjects(): void
    {
        if (! Schema::hasTable('agencies') || ! Schema::hasTable('agency_projects')) {
            return;
        }

        $existingOwnerIds = Agency::query()->withTrashed()->pluck('owner_user_id')->all();

        AgencyProject::query()
            ->select(['owner_user_id', 'name'])
            ->whereNotIn('owner_user_id', $existingOwnerIds)
            ->orderBy('id')
            ->get()
            ->unique('owner_user_id')
            ->each(function (AgencyProject $project): void {
                if ((int) $project->owner_user_id <= 0) {
                    return;
                }

                $owner = User::query()->find((int) $project->owner_user_id);

                if (! $this->isAgencyOwnerAccount($owner)) {
                    return;
                }

                try {
                    Agency::query()->create([
                        'name' => trim((string) $project->name) ?: __('Agency workspace'),
                        'owner_user_id' => (int) $project->owner_user_id,
                    ]);
                } catch (UniqueConstraintViolationException) {
                    //
                }
            });
    }

    public function isAgencyOwnerAccount(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return ! $user->isTeamProvisionedMember() && $user->signedUpAsAgency();
    }

    /**
     * @return Collection<int, Agency>
     */
    public function agenciesForAdmin(): Collection
    {
        $this->syncMissingFromProjects();

        return Agency::query()
            ->with(['owner.plan'])
            ->whereHas('owner', function ($query): void {
                $query->where('team_provisioned_member', false);
            })
            ->latest('id')
            ->get()
            ->filter(fn (Agency $agency) => $this->isAgencyOwnerAccount($agency->owner))
            ->values();
    }

    /**
     * @param  Collection<int, Agency>  $agencies
     * @return array{agencies:int,active:int,teams:int,members:int}
     */
    public function metrics(Collection $agencies): array
    {
        $ownerIds = $agencies->pluck('owner_user_id')->filter()->map(fn ($id) => (int) $id)->unique()->values();

        $teamCount = $ownerIds->isEmpty()
            ? 0
            : (int) Team::query()->whereIn('owner_user_id', $ownerIds)->count();

        $memberCount = 0;

        if ($ownerIds->isNotEmpty() && Schema::hasTable('team_user')) {
            $teamIds = Team::query()->whereIn('owner_user_id', $ownerIds)->pluck('id');

            if ($teamIds->isNotEmpty()) {
                $memberCount = (int) DB::table('team_user')
                    ->whereIn('team_id', $teamIds)
                    ->distinct()
                    ->count('user_id');
            }
        }

        return [
            'agencies' => $agencies->count(),
            'active' => $agencies->filter(fn (Agency $agency) => $agency->isActive())->count(),
            'teams' => $teamCount,
            'members' => $memberCount,
        ];
    }

    public function projectCountForAgency(Agency $agency): int
    {
        if (! Schema::hasTable('agency_projects')) {
            return 0;
        }

        return (int) AgencyProject::query()
            ->where('owner_user_id', (int) $agency->owner_user_id)
            ->whereNotNull('setup_completed_at')
            ->count();
    }

    public function teamCountForAgency(Agency $agency): int
    {
        return (int) Team::query()->where('owner_user_id', (int) $agency->owner_user_id)->count();
    }

    public function memberCountForAgency(Agency $agency): int
    {
        if (! Schema::hasTable('team_user')) {
            return 0;
        }

        $teamIds = Team::query()
            ->where('owner_user_id', (int) $agency->owner_user_id)
            ->pluck('id');

        if ($teamIds->isEmpty()) {
            return 0;
        }

        return (int) DB::table('team_user')
            ->whereIn('team_id', $teamIds)
            ->distinct()
            ->count('user_id');
    }

    /**
     * @return Collection<int, \Modules\AdminPlans\Models\AdminPlan>
     */
    public function agencyPlanOptions(): Collection
    {
        return \Modules\AdminPlans\Models\AdminPlan::query()
            ->where('status', true)
            ->orderBy('position')
            ->get()
            ->filter(function (\Modules\AdminPlans\Models\AdminPlan $plan): bool {
                $permissions = $plan->permissions ?? [];

                return ! empty($permissions['agency_workspace'])
                    || str_contains(strtolower((string) $plan->slug), 'agency')
                    || (int) ($permissions['max_team_members'] ?? 0) >= 15
                    || (int) ($permissions['max_owned_teams'] ?? 0) === -1;
            })
            ->values();
    }

    public function defaultAgencyPlan(): ?\Modules\AdminPlans\Models\AdminPlan
    {
        $options = $this->agencyPlanOptions();

        $match = $options->first(fn (\Modules\AdminPlans\Models\AdminPlan $plan): bool => str_contains(strtolower((string) $plan->slug), 'agency'));

        return $match ?? $options->first();
    }
}
