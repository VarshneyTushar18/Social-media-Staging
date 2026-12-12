<?php

use Illuminate\Support\Facades\DB;
use Modules\AdminUser\Models\User;
use Modules\AppCredits\Models\CreditUsageLog;
use Modules\AppCredits\Support\CreditService;
use Modules\AppSEO\Support\SeoAuditLimitGuard;
use Modules\AppWebsiteBuilder\Models\WebsiteAuditRun;

test('calendar month ai cap blocks after billable runs', function (): void {
    $planId = DB::table('plans')->insertGetId([
        'name' => 'SEO Cap',
        'slug' => 'seo-cap-'.uniqid(),
        'price' => 0,
        'permissions' => json_encode([
            'credits_usage_limit' => -1,
            'seo_ai_runs_per_month' => 1,
        ]),
        'status' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $owner = User::factory()->create(['plan_id' => $planId]);
    app(CreditService::class)->consume($owner, 'seo_health_check_ai', [
        'amount' => 1,
        'unit_cost' => 1,
        'idempotency_key' => 'cap-1',
    ]);

    SeoAuditLimitGuard::assertCanRunAiSeo($owner);
})->throws(RuntimeException::class);

test('non-ai audit cap uses calendar month count', function (): void {
    $planId = DB::table('plans')->insertGetId([
        'name' => 'Audit Cap',
        'slug' => 'audit-cap-'.uniqid(),
        'price' => 0,
        'permissions' => json_encode([
            'seo_audits_per_month' => 1,
        ]),
        'status' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $owner = User::factory()->create(['plan_id' => $planId]);

    WebsiteAuditRun::query()->create([
        'owner_user_id' => $owner->id,
        'agency_project_id' => null,
        'result' => ['used_ai' => false, 'summary' => 'ok'],
    ]);

    SeoAuditLimitGuard::assertCanRunNonAiAudit($owner);
})->throws(RuntimeException::class);

test('refunded ai charge does not count toward monthly ai cap', function (): void {
    $planId = DB::table('plans')->insertGetId([
        'name' => 'SEO Refund Cap',
        'slug' => 'seo-ref-cap-'.uniqid(),
        'price' => 0,
        'permissions' => json_encode([
            'seo_ai_runs_per_month' => 1,
            'credits_usage_limit' => 100,
        ]),
        'status' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $owner = User::factory()->create(['plan_id' => $planId]);
    $service = app(CreditService::class);
    $charge = $service->consume($owner, 'seo_health_check_ai', [
        'amount' => 1,
        'idempotency_key' => 'ref-cap',
    ]);
    $service->refund($charge);

    expect(SeoAuditLimitGuard::billableAiSeoRunsThisCalendarMonth($owner))->toBe(0);
    SeoAuditLimitGuard::assertCanRunAiSeo($owner);
});