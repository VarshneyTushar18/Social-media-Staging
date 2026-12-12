<?php

use Illuminate\Support\Facades\DB;
use Modules\AdminUser\Models\User;
use Modules\AppSEO\Models\SeoSite;
use Modules\AppSEO\Support\SeoPlanLimits;
use Modules\AppSEO\Support\SeoSitesRechecker;
use Modules\AppWebsiteBuilder\Models\WebsiteAuditRun;
use Modules\AppWebsiteBuilder\Support\WebsiteAuditRunner;

test('missing seo_sites_max uses the free default and never unlimited', function (): void {
    $missingId = DB::table('plans')->insertGetId([
        'name' => 'Sites Missing',
        'slug' => 'sites-missing-'.uniqid(),
        'price' => 0,
        'permissions' => json_encode(['seo_audits_per_month' => 5]),
        'status' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $unlimitedId = DB::table('plans')->insertGetId([
        'name' => 'Sites Unlimited Attempt',
        'slug' => 'sites-unlimited-'.uniqid(),
        'price' => 0,
        'permissions' => json_encode(['seo_sites_max' => -1]),
        'status' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $starterId = DB::table('plans')->insertGetId([
        'name' => 'Sites Starter',
        'slug' => 'starter-sites-'.uniqid(),
        'price' => 0,
        'permissions' => json_encode(['seo_sites_max' => 3]),
        'status' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $missing = User::factory()->create(['plan_id' => $missingId]);
    $unlimited = User::factory()->create(['plan_id' => $unlimitedId]);
    $starter = User::factory()->create(['plan_id' => $starterId]);

    expect(SeoPlanLimits::sitesMax($missing->load('plan')))->toBe(SeoPlanLimits::FREE_SITES)
        ->and(SeoPlanLimits::sitesMax($unlimited->load('plan')))->toBe(SeoPlanLimits::FREE_SITES)
        ->and(SeoPlanLimits::sitesMax($starter->load('plan')))->toBe(3)
        ->and(SeoPlanLimits::defaultsForPlanSlug('agency')['seo_sites_max'])->toBe(30);
});

test('scheduler skip logic flags a site when the monthly non-ai audit cap is reached', function (): void {
    $planId = DB::table('plans')->insertGetId([
        'name' => 'Sites Cap',
        'slug' => 'sites-cap-'.uniqid(),
        'price' => 0,
        'permissions' => json_encode([
            'seo_audits_per_month' => 1,
            'seo_sites_max' => 3,
        ]),
        'status' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $owner = User::factory()->create(['plan_id' => $planId]);

    WebsiteAuditRun::query()->create([
        'owner_user_id' => $owner->id,
        'agency_project_id' => null,
        'result' => ['used_ai' => false, 'score' => 70],
    ]);

    $site = SeoSite::query()->create([
        'owner_user_id' => $owner->id,
        'created_by_user_id' => $owner->id,
        'agency_project_id' => null,
        'url' => 'https://example.com',
        'url_normalized' => 'https://example.com',
        'label' => 'Example',
    ]);

    $this->mock(WebsiteAuditRunner::class, function ($mock): void {
        $mock->shouldNotReceive('run');
    });

    $status = app(SeoSitesRechecker::class)->recheck($site);

    expect($status)->toBe('skipped_cap')
        ->and($site->fresh()->cap_skipped_at)->not->toBeNull();
});
