<?php

namespace Modules\AppCredits\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\AdminPlans\Models\AdminPlan;
use Modules\AdminUser\Models\User;

class CreditUsageLog extends Model
{
    public const ENTRY_CHARGE = 'charge';

    public const ENTRY_REFUND = 'refund';

    protected $fillable = [
        'user_id',
        'plan_id',
        'action_key',
        'entry_type',
        'related_usage_log_id',
        'idempotency_key',
        'feature',
        'amount',
        'unit_cost',
        'quantity',
        'credits_before',
        'credits_after',
        'is_unlimited',
        'metadata',
        'ai_provider',
        'ai_model',
        'input_tokens',
        'output_tokens',
        'estimated_usd_cost',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'unit_cost' => 'integer',
            'quantity' => 'integer',
            'credits_before' => 'integer',
            'credits_after' => 'integer',
            'is_unlimited' => 'boolean',
            'metadata' => 'array',
            'estimated_usd_cost' => 'decimal:6',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(AdminPlan::class, 'plan_id');
    }

    public function relatedCharge(): BelongsTo
    {
        return $this->belongsTo(self::class, 'related_usage_log_id');
    }

    /**
     * Net billable ledger rows (charges and refunds).
     */
    public function scopeLedgerEntries(Builder $query): Builder
    {
        return $query->where(function (Builder $builder): void {
            $builder->whereIn('entry_type', [self::ENTRY_CHARGE, self::ENTRY_REFUND])
                ->orWhereNull('entry_type');
        });
    }

    public function scopeCharges(Builder $query): Builder
    {
        return $query->where(function (Builder $builder): void {
            $builder->where('entry_type', self::ENTRY_CHARGE)
                ->orWhereNull('entry_type');
        });
    }

    public function scopeNotRefunded(Builder $query): Builder
    {
        return $query->whereDoesntHave('refunds');
    }

    public function refunds(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(self::class, 'related_usage_log_id')
            ->where('entry_type', self::ENTRY_REFUND);
    }

    public function isCharge(): bool
    {
        return $this->entry_type === self::ENTRY_CHARGE || $this->entry_type === null;
    }

    public function isRefunded(): bool
    {
        return $this->refunds()->exists();
    }
}