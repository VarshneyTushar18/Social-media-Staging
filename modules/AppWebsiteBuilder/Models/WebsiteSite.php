<?php

namespace Modules\AppWebsiteBuilder\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\AdminUser\Models\User;
use Modules\AppAgencyOnboarding\Models\AgencyProject;
use Modules\AppWebsiteBuilder\Support\WebsiteSiteAccess;

class WebsiteSite extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    protected $fillable = [
        'owner_user_id',
        'agency_project_id',
        'name',
        'site_type',
        'build_method',
        'status',
        'subdomain_slug',
        'custom_domain',
        'custom_domain_connected_at',
        'pending_custom_domain',
        'publish_wizard_step',
        'pending_domain_provider',
        'generated_content',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'generated_content' => 'array',
            'published_at' => 'datetime',
            'custom_domain_connected_at' => 'datetime',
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

    public function scopeForProject(Builder $query, ?int $projectId, int $ownerUserId): Builder
    {
        return $query->where('owner_user_id', $ownerUserId)
            ->when(
                $projectId !== null,
                fn (Builder $builder): Builder => $builder->where('agency_project_id', $projectId),
                fn (Builder $builder): Builder => $builder->whereNull('agency_project_id'),
            );
    }

    public function scopeForWorkspace(Builder $query, ?AgencyProject $project, ?User $user): Builder
    {
        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        $ownerIds = WebsiteSiteAccess::siteOwnerUserIdsForListing($user);

        return $query->whereIn('owner_user_id', $ownerIds)
            ->when(
                $project?->id,
                fn (Builder $builder): Builder => $builder->where(function (Builder $scoped) use ($project, $ownerIds): void {
                    $scoped->where('agency_project_id', (int) $project->id)
                        ->orWhere(function (Builder $legacy) use ($ownerIds): void {
                            $legacy->whereNull('agency_project_id')
                                ->whereIn('owner_user_id', $ownerIds);
                        });
                }),
                fn (Builder $builder): Builder => $builder->whereNull('agency_project_id'),
            );
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }
}
