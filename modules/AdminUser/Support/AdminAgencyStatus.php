<?php

namespace Modules\AdminUser\Support;

use Modules\AdminPaymentSubscriptions\Models\PaymentSubscription;
use Modules\AdminUser\Models\Agency;
use Modules\AdminUser\Models\User;

class AdminAgencyStatus
{
    /**
     * @return array{key: string, label: string, variant: string}
     */
    public static function forAgency(Agency $agency): array
    {
        if ((string) ($agency->status ?? 'active') === 'suspended') {
            return ['key' => 'suspended', 'label' => __('Suspended'), 'variant' => 'danger'];
        }

        $owner = $agency->owner;

        if (! $owner) {
            return ['key' => 'unknown', 'label' => __('Unknown'), 'variant' => 'neutral'];
        }

        if ($owner->isInPlanTrial()) {
            return ['key' => 'trial', 'label' => __('Trial'), 'variant' => 'primary'];
        }

        $activeSubscription = PaymentSubscription::activeRecurringForUser((int) $owner->id);

        if ($activeSubscription && (int) $activeSubscription->status === 1 && ! ($owner->plan?->free_plan ?? true)) {
            return ['key' => 'active', 'label' => __('Active'), 'variant' => 'success'];
        }

        if ($owner->plan_expires_at && $owner->plan_expires_at->isPast() && ! ($owner->plan?->free_plan ?? true)) {
            return ['key' => 'expired', 'label' => __('Expired'), 'variant' => 'danger'];
        }

        if ((int) PaymentSubscription::query()->where('uid', $owner->id)->where('status', 2)->exists()) {
            return ['key' => 'cancelled', 'label' => __('Cancelled'), 'variant' => 'neutral'];
        }

        if ($owner->hasActivePlan() && ($owner->plan?->free_plan ?? false)) {
            return ['key' => 'free', 'label' => __('Free'), 'variant' => 'neutral'];
        }

        if (AdminAgencyConfig::ownerIsActiveForMetrics($owner, AdminAgencyConfig::resolveLastActiveAt($agency, $owner))) {
            return ['key' => 'active', 'label' => __('Active'), 'variant' => 'success'];
        }

        if (! $owner->hasActivePlan()) {
            return ['key' => 'past_due', 'label' => __('Past due'), 'variant' => 'warning'];
        }

        return ['key' => 'inactive', 'label' => __('Inactive'), 'variant' => 'neutral'];
    }

    public static function hasActivePaidSubscription(?User $owner): bool
    {
        if (! $owner) {
            return false;
        }

        if ($owner->plan?->free_plan) {
            return false;
        }

        return PaymentSubscription::query()
            ->where('uid', $owner->id)
            ->where('status', 1)
            ->where('amount', '>', 0)
            ->exists();
    }

    public static function isManualGrant(?User $owner): bool
    {
        if (! $owner) {
            return false;
        }

        $subscription = PaymentSubscription::query()
            ->where('uid', $owner->id)
            ->orderByDesc('created')
            ->first();

        if (! $subscription) {
            return false;
        }

        $grant = strtolower(trim((string) ($subscription->grant_source ?? '')));

        if ($grant === 'manual_grant') {
            return true;
        }

        return str_contains(strtolower((string) $subscription->source), 'manual');
    }
}