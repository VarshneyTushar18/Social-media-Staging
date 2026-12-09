<?php

namespace Modules\AdminUser\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\AdminUser\Models\Agency;
use Modules\AdminUser\Models\Team;

class AdminAgencyListQuery
{
    public function __construct(
        protected AdminAgencyDirectory $directory,
    ) {}

    /**
     * @return array{
     *     paginator: LengthAwarePaginator<int, Agency>,
     *     rows: array<int, array<string, mixed>>
     * }
     */
    public function paginated(array $filters): array
    {
        $this->directory->syncMissingFromProjects();

        $perPage = AdminAgencyConfig::perPage();
        $sortField = (string) ($filters['sort'] ?? 'id');
        $sortDir = strtolower((string) ($filters['direction'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $search = trim((string) ($filters['search'] ?? ''));
        $statusFilter = (string) ($filters['status'] ?? '');
        $planFilter = (string) ($filters['plan'] ?? '');

        $query = Agency::query()
            ->with(['owner.plan'])
            ->whereHas('owner', fn (Builder $ownerQuery) => $ownerQuery->where('team_provisioned_member', false));

        if (Schema::hasColumn('agencies', 'deleted_at')) {
            $query->whereNull('deleted_at');
        }

        if ($search !== '') {
            $term = '%'.$search.'%';
            $query->where(function (Builder $inner) use ($term): void {
                $inner->where('name', 'like', $term)
                    ->orWhereHas('owner', function (Builder $ownerQuery) use ($term): void {
                        $ownerQuery->where('name', 'like', $term)
                            ->orWhere('email', 'like', $term)
                            ->orWhere('username', 'like', $term);
                    });
            });
        }

        if ($planFilter !== '') {
            $query->whereHas('owner', fn (Builder $ownerQuery) => $ownerQuery->where('plan_id', (int) $planFilter));
        }

        $paginator = $query->orderBy(
            match ($sortField) {
                'name' => 'name',
                'onboarded' => 'created_at',
                'last_active' => Schema::hasColumn('agencies', 'last_active_at') ? 'last_active_at' : 'updated_at',
                default => 'id',
            },
            $sortDir,
        )->paginate($perPage);

        $agencies = collect($paginator->items());
        $ownerIds = $agencies->pluck('owner_user_id')->filter()->map(fn ($id) => (int) $id)->unique()->values();

        $teamCounts = $ownerIds->isEmpty()
            ? collect()
            : Team::query()
                ->select('owner_user_id', DB::raw('COUNT(*) as aggregate'))
                ->whereIn('owner_user_id', $ownerIds)
                ->groupBy('owner_user_id')
                ->pluck('aggregate', 'owner_user_id');

        $memberCounts = $this->memberCountsForOwners($ownerIds->all());

        $rows = $agencies->map(function (Agency $agency) use ($teamCounts, $memberCounts): array {
            $ownerId = (int) $agency->owner_user_id;
            $owner = $agency->owner;
            $credit = $owner ? $owner->creditSummary() : ['remaining' => null, 'used' => 0];
            $status = AdminAgencyStatus::forAgency($agency);
            $planDetails = $agency->activePlanDetails();
            $lastActive = AdminAgencyConfig::resolveLastActiveAt($agency, $owner);

            return [
                'agency' => $agency,
                'teams' => (int) ($teamCounts[$ownerId] ?? 0),
                'members' => (int) ($memberCounts[$ownerId] ?? 0),
                'credits_remaining' => $credit['remaining'] ?? $credit['total_remaining'] ?? null,
                'credits_used' => (int) ($credit['used'] ?? 0),
                'status' => $status,
                'plan_details' => $planDetails,
                'manual_grant' => AdminAgencyStatus::isManualGrant($owner),
                'last_active' => $lastActive,
                'is_internal' => AdminAgencyConfig::isInternalAgency($agency),
                'display_name' => trim((string) $agency->name) !== '' ? $agency->name : ($owner?->name ?? __('Agency')),
            ];
        });

        return [
            'paginator' => $paginator,
            'rows' => $this->filterRowsByStatus($rows, $statusFilter),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function allRows(array $filters): array
    {
        $filters['page'] = 1;
        $savedPerPage = config('admin_agencies.per_page');
        config(['admin_agencies.per_page' => 5000]);

        $result = $this->paginated($filters);

        config(['admin_agencies.per_page' => $savedPerPage]);

        return $result['rows'];
    }

    /**
     * @param  \Illuminate\Support\Collection<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    protected function filterRowsByStatus($rows, string $statusFilter): array
    {
        if ($statusFilter === '') {
            return $rows->all();
        }

        return $rows->filter(fn (array $row) => ($row['status']['key'] ?? '') === $statusFilter)->values()->all();
    }

    /**
     * @param  list<int>  $ownerIds
     * @return array<int, int>
     */
    protected function memberCountsForOwners(array $ownerIds): array
    {
        if ($ownerIds === [] || ! Schema::hasTable('team_user')) {
            return [];
        }

        $teamRows = Team::query()
            ->whereIn('owner_user_id', $ownerIds)
            ->get(['id', 'owner_user_id']);

        if ($teamRows->isEmpty()) {
            return [];
        }

        $teamIdToOwner = $teamRows->pluck('owner_user_id', 'id');
        $counts = array_fill_keys($ownerIds, 0);

        $memberRows = DB::table('team_user')
            ->whereIn('team_id', $teamRows->pluck('id'))
            ->select('team_id', 'user_id')
            ->get();

        $seen = [];

        foreach ($memberRows as $row) {
            $ownerId = (int) ($teamIdToOwner[$row->team_id] ?? 0);

            if ($ownerId <= 0) {
                continue;
            }

            $key = $ownerId.':'.$row->user_id;

            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $counts[$ownerId] = ($counts[$ownerId] ?? 0) + 1;
        }

        return $counts;
    }
}