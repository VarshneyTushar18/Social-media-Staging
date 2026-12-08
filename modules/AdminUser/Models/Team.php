<?php

namespace Modules\AdminUser\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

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

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot(['role', 'permissions', 'managed_account_ids'])
            ->withTimestamps();
    }
}
