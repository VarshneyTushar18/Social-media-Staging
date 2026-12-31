<?php

namespace Modules\AppCredits\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\AdminUser\Models\User;

class CreditRequest extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'requester_user_id',
        'workspace_owner_user_id',
        'team_id',
        'amount',
        'message',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'requester_user_id' => 'integer',
            'workspace_owner_user_id' => 'integer',
            'team_id' => 'integer',
            'amount' => 'integer',
        ];
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_user_id');
    }

    public function workspaceOwner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'workspace_owner_user_id');
    }
}