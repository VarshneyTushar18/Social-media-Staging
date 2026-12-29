<?php

namespace Modules\AdminUser\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\AdminUser\Support\AdminAgencyConfig;
use Modules\AdminUser\Support\AdminAgencyStatus;
use Modules\AppAgencyOnboarding\Support\AgencyOnboarding;

class Agency extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'owner_user_id',
        'is_internal',
        'status',
        'suspended_at',
        'suspend_reason',
        'suspend_note',
        'last_active_at',
    ];

    protected function casts(): array
    {
        return [
            'is_internal' => 'boolean',
            'suspended_at' => 'datetime',
            'last_active_at' => 'datetime',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function teams(): HasMany
    {
        return $this->hasMany(Team::class, 'owner_user_id', 'owner_user_id');
    }

    public function isActive(): bool
    {
        $owner = $this->owner;

        if (! $owner || $owner->isTeamProvisionedMember()) {
            return false;
        }

        if ((string) ($this->status ?? 'active') === 'suspended') {
            return false;
        }

        return AdminAgencyConfig::ownerIsActiveForMetrics(
            $owner,
            AdminAgencyConfig::resolveLastActiveAt($this, $owner),
        );
    }

    public function statusLabel(): string
    {
        return AdminAgencyStatus::forAgency($this)['label'];
    }

    public function statusBadgeVariant(): string
    {
        return AdminAgencyStatus::forAgency($this)['variant'];
    }

    public function displayName(): string
    {
        $owner = $this->owner;

        if ($owner?->signedUpAsIndividual()) {
            $ownerName = trim((string) ($owner->name ?? ''));

            return $ownerName !== '' ? $ownerName : __('Individual');
        }

        $agencyName = trim((string) $this->name);

        if ($agencyName !== '') {
            return $agencyName;
        }

        $ownerName = trim((string) ($owner?->name ?? ''));

        return $ownerName !== '' ? $ownerName : __('Agency');
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $initials = '';

        foreach ($parts as $part) {
            if ($part === '') {
                continue;
            }

            $initials .= strtoupper(substr($part, 0, 1));

            if (strlen($initials) >= 2) {
                break;
            }
        }

        if ($initials === '') {
            return 'A';
        }

        return substr($initials, 0, 2);
    }

    public function planLabel(): string
    {
        $planName = trim((string) ($this->owner?->plan?->name ?? ''));

        if ($planName === '') {
            return __('Free');
        }

        return $planName;
    }

    /**
     * @return array{
     *     name: string,
     *     slug: string,
     *     is_active: bool,
     *     is_trial: bool,
     *     price_label: string|null,
     *     started_at: string|null,
     *     expires_at: string|null,
     *     status_label: string,
     *     status_variant: string,
     * }
     */
    public function activePlanDetails(): array
    {
        $owner = $this->owner;
        $plan = $owner?->plan;

        $isActive = $owner?->hasActivePlan() ?? false;
        $isTrial = $owner?->isInPlanTrial() ?? false;

        $statusLabel = match (true) {
            $isTrial => __('Trial'),
            $isActive => __('Active'),
            $plan !== null => __('Inactive'),
            default => __('No plan'),
        };

        $statusVariant = match (true) {
            $isTrial => 'primary',
            $isActive => 'success',
            $plan !== null => 'danger',
            default => 'neutral',
        };

        $priceLabel = null;

        if ($plan && ! $plan->free_plan) {
            $priceLabel = $plan->currency_symbol.number_format((float) $plan->price, 2);
        } elseif ($plan?->free_plan) {
            $priceLabel = __('Free');
        }

        return [
            'name' => trim((string) ($plan?->name ?? '')) !== '' ? (string) $plan->name : __('No plan assigned'),
            'slug' => (string) ($plan?->slug ?? ''),
            'is_active' => $isActive,
            'is_trial' => $isTrial,
            'price_label' => $priceLabel,
            'started_at' => $owner?->plan_started_at?->format('Y-m-d'),
            'expires_at' => $owner?->plan_expires_at?->format('Y-m-d'),
            'status_label' => $statusLabel,
            'status_variant' => $statusVariant,
        ];
    }

    public function ownerInitials(): string
    {
        $owner = $this->owner;

        if ($owner?->signedUpAsIndividual()) {
            return trim((string) ($owner->name ?? '')) !== ''
                ? $owner->initials()
                : $this->initials();
        }

        if (trim((string) $this->name) !== '') {
            return $this->initials();
        }

        if ($owner && trim((string) $owner->name) !== '') {
            return $owner->initials();
        }

        return $this->initials();
    }

    public function onboardedAt(): ?\Carbon\CarbonInterface
    {
        $owner = $this->owner;

        $value = $owner
            ? ($owner->onboarding_plan_chosen_at ?? $owner->created_at)
            : $this->created_at;

        if ($value === null) {
            return null;
        }

        return $value instanceof \Carbon\CarbonInterface
            ? $value
            : \Illuminate\Support\Carbon::parse($value);
    }
}