<?php

namespace Modules\AppSEO\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\AdminUser\Models\User;
use Modules\AppAgencyOnboarding\Models\AgencyProject;

class SeoPagespeedRun extends Model
{
    protected $fillable = [
        'actor_user_id',
        'owner_user_id',
        'agency_project_id',
        'url',
        'mobile_score',
        'desktop_score',
        'reports',
    ];

    protected function casts(): array
    {
        return [
            'reports' => 'array',
            'mobile_score' => 'integer',
            'desktop_score' => 'integer',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function agencyProject(): BelongsTo
    {
        return $this->belongsTo(AgencyProject::class, 'agency_project_id');
    }

    public function scopeForActor(Builder $query, int $userId): Builder
    {
        return $query->where('actor_user_id', $userId);
    }
}
