<?php

namespace Modules\AdminUser\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Modules\AdminUser\Models\Agency;
use Modules\AdminUser\Models\User;

class AdminAgencyConfig
{
    public static function activeLoginDays(): int
    {
        return max(1, (int) config('admin_agencies.active_login_days', 30));
    }

    public static function perPage(): int
    {
        return max(1, min(100, (int) config('admin_agencies.per_page', 20)));
    }

    /**
     * @return list<string>
     */
    public static function platformOwnerEmails(): array
    {
        return collect(config('admin_agencies.platform_owner_emails', []))
            ->filter(fn ($email) => is_string($email) && trim($email) !== '')
            ->map(fn ($email) => strtolower(trim($email)))
            ->values()
            ->all();
    }

    public static function isPlatformOwnerEmail(?string $email): bool
    {
        if ($email === null || trim($email) === '') {
            return false;
        }

        return in_array(strtolower(trim($email)), self::platformOwnerEmails(), true);
    }

    public static function isInternalAgency(Agency $agency): bool
    {
        if ((bool) ($agency->is_internal ?? false)) {
            return true;
        }

        $owner = $agency->owner;

        return $owner !== null && self::isPlatformOwnerEmail($owner->email);
    }

    public static function ownerIsActiveForMetrics(User $owner, ?CarbonInterface $lastActiveAt): bool
    {
        if ($owner->isInPlanTrial() || $owner->hasActivePlan()) {
            if ($owner->isInPlanTrial()) {
                return true;
            }

            if ($owner->hasActivePlan() && ! ($owner->plan?->free_plan ?? false)) {
                return true;
            }

            if ($owner->hasActivePlan() && ($owner->plan?->free_plan ?? false)) {
                // Free plan alone does not make the agency "active".
            }
        }

        $threshold = now()->subDays(self::activeLoginDays());
        $lastActive = $lastActiveAt ?? $owner->updated_at;

        if ($lastActive instanceof CarbonInterface) {
            return $lastActive->greaterThanOrEqualTo($threshold);
        }

        if ($lastActive !== null) {
            return Carbon::parse($lastActive)->greaterThanOrEqualTo($threshold);
        }

        return false;
    }

    public static function resolveLastActiveAt(Agency $agency, ?User $owner = null): ?CarbonInterface
    {
        $owner ??= $agency->owner;

        if ($agency->last_active_at instanceof CarbonInterface) {
            return $agency->last_active_at;
        }

        if ($agency->last_active_at !== null) {
            return Carbon::parse($agency->last_active_at);
        }

        if ($owner?->updated_at instanceof CarbonInterface) {
            return $owner->updated_at;
        }

        return null;
    }
}