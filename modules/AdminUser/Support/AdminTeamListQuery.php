<?php

namespace Modules\AdminUser\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Modules\AdminUser\Models\Agency;
use Modules\AdminUser\Models\Team;
use Modules\AdminUser\Models\User;
use Modules\AppAgencyOnboarding\Models\AgencyProject;
class AdminTeamListQuery
{
    /**
     * @return array{
     *     agencies: int,
     *     teams: int,
     *     members: int
     * }
     */
    public function metrics(): array
    {
        $agencyMetrics = app(AdminAgencyMetrics::class)->summarize();

        $memberCount = (int) Team::query()
            ->withCount('members')
            ->get()
            ->sum('members_count');

        return [
            'agencies' => (int) ($agencyMetrics['customer_agencies'] ?? 0),
            'teams' => (int) Team::query()->count(),
            'members' => $memberCount,
        ];
    }

    /**
     * @return Collection<int, Agency>
     */
    public function agencyFilterOptions(): Collection
    {
        return Agency::query()
            ->orderBy('name')
            ->get(['id', 'name', 'owner_user_id']);
    }

    /**
     * @return Collection<int, User>
     */
    public function ownerFilterOptions(): Collection
    {
        $ownerIds = Team::query()
            ->whereNotNull('owner_user_id')
            ->distinct()
            ->pluck('owner_user_id');

        if ($ownerIds->isEmpty()) {
            return collect();
        }

        return User::query()
            ->whereIn('id', $ownerIds)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }

    public function paginate(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        return $this->filteredQuery($filters)->latest('id')->paginate($perPage);
    }

    /**
     * @return Collection<int, Team>
     */
    public function allFiltered(array $filters): Collection
    {
        return $this->filteredQuery($filters)->latest('id')->get();
    }

    /**
     * @param  array{search?: string, agency_id?: int|string, owner_id?: int|string, status?: string}  $filters
     * @return Builder<Team>
     */
    public function filteredQuery(array $filters): Builder
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $agencyId = (int) ($filters['agency_id'] ?? 0);
        $ownerId = (int) ($filters['owner_id'] ?? 0);
        $status = (string) ($filters['status'] ?? '');

        $agencyOwnerId = $agencyId > 0
            ? (int) Agency::query()->whereKey($agencyId)->value('owner_user_id')
            : 0;

        $query = Team::query()
            ->with(['owner', 'agencyProject'])
            ->withCount('members');

        if ($search !== '') {
            $term = '%'.$search.'%';
            $agencyOwnerIdsForName = Agency::query()
                ->where('name', 'like', $term)
                ->pluck('owner_user_id');

            $query->where(function (Builder $inner) use ($term, $agencyOwnerIdsForName): void {
                $inner->where('name', 'like', $term)
                    ->orWhere('slug', 'like', $term)
                    ->orWhereHas('owner', function (Builder $ownerQuery) use ($term): void {
                        $ownerQuery->where('name', 'like', $term)
                            ->orWhere('email', 'like', $term);
                    });

                if ($agencyOwnerIdsForName->isNotEmpty()) {
                    $inner->orWhereIn('owner_user_id', $agencyOwnerIdsForName);
                }

                $inner->orWhere(function (Builder $unowned) use ($term): void {
                    $unowned->whereNull('owner_user_id')
                        ->whereHas('agencyProject', fn (Builder $projectQuery) => $projectQuery->where('name', 'like', $term));
                });
            });
        }

        if ($agencyOwnerId > 0) {
            $query->where('owner_user_id', $agencyOwnerId);
        }

        if ($ownerId > 0) {
            $query->where('owner_user_id', $ownerId);
        }

        if ($status === 'active') {
            $query->whereNotNull('owner_user_id');
        } elseif ($status === 'inactive') {
            $query->whereNull('owner_user_id');
        } elseif ($status === 'needs_owner') {
            $query->whereNull('owner_user_id');
        }

        return $query;
    }

    public function agencyLabelForTeam(Team $team, Collection $agenciesByOwner): string
    {
        $ownerId = (int) $team->owner_user_id;

        if ($ownerId > 0 && $agenciesByOwner->has($ownerId)) {
            return (string) $agenciesByOwner->get($ownerId);
        }

        $projectName = trim((string) ($team->agencyProject?->name ?? ''));

        return $projectName !== '' ? $projectName : __('Unassigned agency');
    }

    public function agencyHostForTeam(Team $team): string
    {
        $email = trim((string) ($team->owner?->email ?? ''));

        if ($email === '' || ! str_contains($email, '@')) {
            return '—';
        }

        return Str::after($email, '@');
    }

    public function teamStatus(Team $team, ?Agency $agency): array
    {
        if (! $team->owner_user_id) {
            return ['key' => 'inactive', 'label' => __('Inactive'), 'variant' => 'neutral'];
        }

        if ($agency && (string) $agency->status === 'suspended') {
            return ['key' => 'inactive', 'label' => __('Inactive'), 'variant' => 'neutral'];
        }

        return ['key' => 'active', 'label' => __('Active'), 'variant' => 'success'];
    }

    /**
     * @return Collection<int, string>
     */
    public function agenciesByOwnerNames(): Collection
    {
        return Agency::query()
            ->with('owner')
            ->get()
            ->mapWithKeys(fn (Agency $agency) => [(int) $agency->owner_user_id => $agency->displayName()]);
    }

    /**
     * @return Collection<int, Agency>
     */
    public function agenciesByOwnerModels(): Collection
    {
        return Agency::query()
            ->get()
            ->keyBy('owner_user_id');
    }

    /**
     * Workspace summary shown in the team “View details” modal.
     *
     * @return array{
     *     name: string,
     *     created_at: ?Carbon,
     *     teams_count: int,
     *     members_count: int,
     *     owner_name: string,
     *     owner_email: string,
     *     agency_id: ?int,
     *     owner_user_id: int,
     *     status: array{label: string, variant: string}
     * }
     */
    public function workspaceDetailsForTeam(Team $team, Collection $agenciesByOwner): array
    {
        $ownerUserId = (int) ($team->owner_user_id ?: ($team->agencyProject?->owner_user_id ?? 0));

        $projectIds = [];
        if ($ownerUserId > 0) {
            $projectIds = AgencyProject::query()
                ->where('owner_user_id', $ownerUserId)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        } elseif ($team->agency_project_id) {
            $projectIds = [(int) $team->agency_project_id];
        }

        $workspaceTeams = Team::query()
            ->forAgencyWorkspace($ownerUserId, $projectIds)
            ->withCount('members')
            ->get();

        $agency = $ownerUserId > 0
            ? Agency::query()->with('owner')->where('owner_user_id', $ownerUserId)->first()
            : null;

        $workspaceOwner = $agency?->owner ?? $team->owner;

        $createdAt = $agency?->onboardedAt()
            ?? $agency?->created_at
            ?? $team->agencyProject?->created_at
            ?? $team->created_at;

        $status = $agency
            ? ['label' => $agency->statusLabel(), 'variant' => $agency->statusBadgeVariant()]
            : ['label' => __('Inactive'), 'variant' => 'neutral'];

        if ($agency && (string) $agency->status === 'suspended') {
            $status = ['label' => __('Inactive'), 'variant' => 'neutral'];
        } elseif ($agency && $agency->isActive()) {
            $status = ['label' => __('Active'), 'variant' => 'success'];
        }

        return [
            'name' => $this->agencyLabelForTeam($team, $agenciesByOwner),
            'created_at' => $createdAt instanceof Carbon ? $createdAt : ($createdAt ? Carbon::parse($createdAt) : null),
            'teams_count' => $workspaceTeams->count(),
            'members_count' => (int) $workspaceTeams->sum('members_count'),
            'owner_name' => trim((string) ($workspaceOwner?->name ?? '')),
            'owner_email' => trim((string) ($workspaceOwner?->email ?? '')),
            'agency_id' => $agency?->id ? (int) $agency->id : null,
            'owner_user_id' => $ownerUserId,
            'status' => $status,
        ];
    }
}