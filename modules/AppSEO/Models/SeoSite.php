<?php

namespace Modules\AppSEO\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\AdminUser\Models\User;
use Modules\AppAgencyOnboarding\Models\AgencyProject;
use Modules\AppWebsiteBuilder\Models\WebsiteAuditRun;

class SeoSite extends Model
{
    protected $fillable = [
        'owner_user_id',
        'created_by_user_id',
        'agency_project_id',
        'url',
        'url_normalized',
        'label',
        'last_score',
        'last_audited_at',
        'cap_skipped_at',
        'last_failed_at',
        'last_error',
    ];

    protected function casts(): array
    {
        return [
            'last_score' => 'integer',
            'last_audited_at' => 'datetime',
            'cap_skipped_at' => 'datetime',
            'last_failed_at' => 'datetime',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function agencyProject(): BelongsTo
    {
        return $this->belongsTo(AgencyProject::class, 'agency_project_id');
    }

    public function auditRuns(): HasMany
    {
        return $this->hasMany(WebsiteAuditRun::class, 'seo_site_id');
    }

    public function scopeForProject(Builder $query, int $ownerUserId, ?int $projectId): Builder
    {
        return $query
            ->where('owner_user_id', $ownerUserId)
            ->when(
                $projectId !== null,
                fn (Builder $builder): Builder => $builder->where('agency_project_id', $projectId),
                fn (Builder $builder): Builder => $builder->whereNull('agency_project_id'),
            );
    }

    public function isCapSkipped(): bool
    {
        return $this->cap_skipped_at !== null;
    }

    public function hasFailedCheckPending(): bool
    {
        if ($this->last_failed_at === null) {
            return false;
        }

        if ($this->last_audited_at === null) {
            return true;
        }

        return $this->last_failed_at->greaterThan($this->last_audited_at);
    }
}
