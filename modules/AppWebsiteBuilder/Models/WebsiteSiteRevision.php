<?php

namespace Modules\AppWebsiteBuilder\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebsiteSiteRevision extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'website_site_id',
        'owner_user_id',
        'agency_project_id',
        'trigger',
        'generated_content',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'generated_content' => 'array',
            'meta' => 'array',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(WebsiteSite::class, 'website_site_id');
    }
}