<?php

namespace Modules\AdminUser\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\AdminUser\Models\Agency;
use Modules\AdminUser\Models\Team;
use Modules\AdminPlans\Models\AdminPlan;

class AdminAgencyMetrics
{
    public function __construct(
        protected AdminAgencyDirectory $directory,
    ) {}

    /**
     * @return array{
     *     customer_agencies: int,
     *     active: int,
     *     teams: int,
     *     members: int,
     *     paid: int,
     *     free: int,
     *     avg_teams: float
     * }
     */
    public function summarize(): array
    {
        $this->directory->syncMissingFromProjects();

        $all = Agency::query()
            ->with(['owner.plan'])
            ->whereHas('owner', fn ($q) => $q->where('team_provisioned_member', false));

        if (Schema::hasColumn('agencies', 'deleted_at')) {
            $all->whereNull('deleted_at');
        }

        /** @var Collection<int, Agency> $agencies */
        $agencies = $all->get();

        $active = $agencies->filter(function (Agency $agency): bool {
            $owner = $agency->owner;

            if (! $owner) {
                return false;
            }

            return AdminAgencyConfig::ownerIsActiveForMetrics(
                $owner,
                AdminAgencyConfig::resolveLastActiveAt($agency, $owner),
            );
        });

        $paid = $agencies->filter(fn (Agency $agency) => $agency->owner?->plan && ! ($agency->owner->plan->free_plan ?? true));
        $free = $agencies->filter(fn (Agency $agency) => $agency->owner?->plan?->free_plan ?? ! $agency->owner?->plan);

        $ownerIds = $agencies->pluck('owner_user_id')->filter()->map(fn ($id) => (int) $id)->unique();
        $teamCount = $ownerIds->isEmpty() ? 0 : (int) Team::query()->whereIn('owner_user_id', $ownerIds)->count();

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

        $agencyCount = $agencies->count();

        return [
            'customer_agencies' => $agencyCount,
            'active' => $active->count(),
            'teams' => $teamCount,
            'members' => $memberCount,
            'paid' => $paid->count(),
            'free' => $free->count(),
            'avg_teams' => $agencyCount > 0 ? round($teamCount / $agencyCount, 1) : 0.0,
        ];
    }

    /**
     * @return Collection<int, AdminPlan>
     */
    public function planFilters(): Collection
    {
        return AdminPlan::query()
            ->where('status', true)
            ->orderBy('position')
            ->orderBy('name')
            ->get(['id', 'name']);
    }
}