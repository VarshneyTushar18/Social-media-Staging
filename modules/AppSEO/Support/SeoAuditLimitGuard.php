<?php

namespace Modules\AppSEO\Support;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Modules\AdminUser\Models\User;
use Modules\AppCredits\Models\CreditUsageLog;
use Modules\AppWebsiteBuilder\Models\WebsiteAuditRun;
use RuntimeException;

final class SeoAuditLimitGuard
{
    public static function assertRateLimit(User $user): void
    {
        $minuteKey = 'seo-audit:minute:'.$user->id;
        if (RateLimiter::tooManyAttempts($minuteKey, 5)) {
            throw new RuntimeException(__('Too many audit requests. Please wait and try again.'));
        }
        RateLimiter::hit($minuteKey, 60);
    }

    public static function assertCanRunNonAiAudit(User $actor): void
    {
        $owner = SeoWorkspaceOwner::resolve($actor);
        if ($owner === null) {
            throw new RuntimeException(__('Workspace owner not found.'));
        }

        $limit = (int) $owner->planLimit('seo_audits_per_month', -1);
        if ($limit === -1) {
            return;
        }

        if (self::nonAiAuditCountThisCalendarMonth($owner) >= $limit) {
            throw new RuntimeException(__('Monthly non-AI audit limit reached for your plan.'));
        }
    }

    public static function assertCanRunAiSeo(User $actor): void
    {
        $owner = SeoWorkspaceOwner::resolve($actor);
        if ($owner === null) {
            throw new RuntimeException(__('Workspace owner not found.'));
        }

        $limit = (int) $owner->planLimit('seo_ai_runs_per_month', -1);
        if ($limit === -1) {
            return;
        }

        if (self::billableAiSeoRunsThisCalendarMonth($owner) >= $limit) {
            throw new RuntimeException(__('Monthly AI SEO run limit reached for your plan.'));
        }
    }

    public static function nonAiAuditCountThisCalendarMonth(User $owner): int
    {
        if (! Schema::hasTable('website_audit_runs')) {
            return 0;
        }

        return (int) WebsiteAuditRun::query()
            ->where('owner_user_id', $owner->id)
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)
            ->where('result->used_ai', false)
            ->count();
    }

    public static function billableAiSeoRunsThisCalendarMonth(User $owner): int
    {
        if (! Schema::hasTable('credit_usage_logs')) {
            return 0;
        }

        return (int) CreditUsageLog::query()
            ->where('user_id', $owner->id)
            ->where('action_key', 'seo_health_check_ai')
            ->charges()
            ->notRefunded()
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)
            ->count();
    }
}