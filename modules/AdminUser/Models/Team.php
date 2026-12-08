<?php

namespace Modules\AdminUser\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Modules\AppAgencyOnboarding\Models\AgencyProject;
use Modules\AppAgencyOnboarding\Support\AgencyProjectScope;

class Team extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'owner_user_id',
        'agency_project_id',
        'enabled_modules',
        'enabled_agents',
        'enabled_agent_features',
    ];

    protected function casts(): array
    {
        return [
            'enabled_modules' => 'array',
            'enabled_agents' => 'array',
            'enabled_agent_features' => 'array',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function agencyProject(): BelongsTo
    {
        return $this->belongsTo(AgencyProject::class, 'agency_project_id');
    }

    /**
     * Teams that belong to one agency owner's workspace (by owner or project).
     *
     * @param  Builder<self>  $query
     * @param  array<int, int>  $projectIds
     */
    public function scopeForAgencyWorkspace(Builder $query, int $ownerUserId, array $projectIds): Builder
    {
        return $query->where(function (Builder $inner) use ($ownerUserId, $projectIds): void {
            $hasOwner = $ownerUserId > 0;
            $hasProjects = $projectIds !== [] && AgencyProjectScope::teamsColumnExists();

            if ($hasOwner) {
                $inner->where('owner_user_id', $ownerUserId);
            }

            if ($hasProjects) {
                if ($hasOwner) {
                    $inner->orWhereIn('agency_project_id', $projectIds);
                } else {
                    $inner->whereIn('agency_project_id', $projectIds);
                }
            }

            if (! $hasOwner && ! $hasProjects) {
                $inner->whereRaw('0 = 1');
            }
        });
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot(['role', 'permissions', 'managed_account_ids'])
            ->withTimestamps();
    }
}
