<?php

use Illuminate\Support\Facades\DB;
use Modules\AdminUser\Models\User;
use Modules\AppCredits\Models\CreditTopupLedger;
use Modules\AppCredits\Models\CreditUsageLog;
use Modules\AppCredits\Support\CreditService;

test('refund restores top-up lots and net usage is zero', function (): void {
    $planId = DB::table('plans')->insertGetId([
        'name' => 'Test Plan',
        'slug' => 'test-credits-'.uniqid(),
        'price' => 0,
        'permissions' => json_encode(['credits_usage_limit' => 100]),
        'status' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $user = User::factory()->create([
        'plan_id' => $planId,
        'plan_started_at' => now()->subDay(),
    ]);

    $lot = CreditTopupLedger::query()->create([
        'user_id' => $user->id,
        'credit_pack_id' => null,
        'payment_history_id' => null,
        'type' => 'purchase',
        'amount' => 50,
        'remaining' => 50,
        'expires_at' => null,
        'metadata' => [],
    ]);

    $service = app(CreditService::class);
    $charge = $service->consume($user, 'test_action', [
        'amount' => 10,
        'unit_cost' => 10,
    ]);

    $lot->refresh();
    expect((int) $lot->remaining)->toBe(40);
    expect($service->used($user))->toBe(10);

    $refund = $service->refund($charge, 'test failure');
    expect($refund->entry_type)->toBe(CreditUsageLog::ENTRY_REFUND);
    expect($refund->plan_id)->toBe($planId);
    expect($refund->amount)->toBe(-10);

    $lot->refresh();
    expect((int) $lot->remaining)->toBe(50);
    expect($service->used($user))->toBe(0);
});

test('idempotency key returns existing charge without double spend', function (): void {
    $planId = DB::table('plans')->insertGetId([
        'name' => 'Test Plan 2',
        'slug' => 'test-idem-'.uniqid(),
        'price' => 0,
        'permissions' => json_encode(['credits_usage_limit' => 100]),
        'status' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $user = User::factory()->create(['plan_id' => $planId]);

    $service = app(CreditService::class);
    $key = 'idem-'.uniqid();

    $first = $service->consume($user, 'test_action', [
        'amount' => 3,
        'unit_cost' => 3,
        'idempotency_key' => $key,
    ]);

    $second = $service->consume($user, 'test_action', [
        'amount' => 3,
        'unit_cost' => 3,
        'idempotency_key' => $key,
    ]);

    expect($second->id)->toBe($first->id);
    expect($service->used($user))->toBe(3);
});

test('refunded seo ai charge does not count as billable ai run', function (): void {
    $planId = DB::table('plans')->insertGetId([
        'name' => 'SEO Plan',
        'slug' => 'test-seo-'.uniqid(),
        'price' => 0,
        'permissions' => json_encode(['credits_usage_limit' => 100]),
        'status' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $user = User::factory()->create(['plan_id' => $planId]);
    $service = app(CreditService::class);

    $charge = $service->consume($user, 'seo_health_check_ai', [
        'amount' => 1,
        'unit_cost' => 1,
        'idempotency_key' => 'seo-run-1',
    ]);
    $service->refund($charge);

    $count = CreditUsageLog::query()
        ->where('user_id', $user->id)
        ->where('action_key', 'seo_health_check_ai')
        ->charges()
        ->notRefunded()
        ->count();

    expect($count)->toBe(0);
});