<?php

namespace Modules\AppSEO\Support;

use Modules\AdminUser\Models\User;

final class SeoPlanLimits
{
    public const FREE_AI_RUNS = 2;

    public const FREE_AUDITS = 5;

    public const FREE_AI_CREDIT_COST = 2;

    public const FREE_PAGES_PER_RUN = 1;

    public static function aiRunsPerMonth(User $user): int
    {
        return self::intLimit($user, 'seo_ai_runs_per_month', self::FREE_AI_RUNS);
    }

    public static function auditsPerMonth(User $user): int
    {
        return self::intLimit($user, 'seo_audits_per_month', self::FREE_AUDITS);
    }

    public static function aiCreditCost(User $user): int
    {
        return max(0, self::intLimit($user, 'credit_cost_seo_health_check_ai', self::FREE_AI_CREDIT_COST));
    }

    /**
     * @return array{
     *     seo_ai_runs_per_month: int,
     *     seo_audits_per_month: int,
     *     credit_cost_seo_health_check_ai: int,
     *     seo_audit_pages_per_run: int,
     * }
     */
    public static function defaultsForPlanSlug(string $slug): array
    {
        $slug = strtolower(trim($slug));

        if ($slug === 'free') {
            return self::pack(self::FREE_AI_RUNS, self::FREE_AUDITS, self::FREE_AI_CREDIT_COST);
        }

        if (str_contains($slug, 'starter')) {
            return self::pack(10, 30, 1);
        }

        if (str_contains($slug, 'growth')) {
            return self::pack(40, 120, 1);
        }

        if (str_contains($slug, 'agency')) {
            return self::pack(200, 500, 1);
        }

        return self::pack(self::FREE_AI_RUNS, self::FREE_AUDITS, self::FREE_AI_CREDIT_COST);
    }

    /**
     * @return array<string, int>
     */
    protected static function pack(int $aiRuns, int $audits, int $creditCost): array
    {
        return [
            'seo_ai_runs_per_month' => $aiRuns,
            'seo_audits_per_month' => $audits,
            'credit_cost_seo_health_check_ai' => $creditCost,
            'seo_audit_pages_per_run' => self::FREE_PAGES_PER_RUN,
        ];
    }

    protected static function intLimit(User $user, string $key, int $fallback): int
    {
        $permissions = $user->plan?->permissions;

        if (! is_array($permissions) || ! array_key_exists($key, $permissions)) {
            return $fallback;
        }

        return (int) $permissions[$key];
    }
}