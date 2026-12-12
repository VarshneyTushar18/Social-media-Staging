<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\AppSEO\Support\SeoPlanLimits;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('seo_sites')) {
            Schema::create('seo_sites', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('owner_user_id');
                $table->unsignedBigInteger('created_by_user_id');
                $table->unsignedBigInteger('agency_project_id')->nullable();
                $table->string('url', 2048);
                $table->string('url_normalized', 2048);
                $table->string('label', 120);
                $table->unsignedSmallInteger('last_score')->nullable();
                $table->timestamp('last_audited_at')->nullable();
                $table->timestamp('cap_skipped_at')->nullable();
                $table->timestamps();

                $table->index(['owner_user_id', 'agency_project_id'], 'seo_sites_owner_project_idx');
                $table->index(['agency_project_id', 'created_at'], 'seo_sites_project_created_idx');
            });
        }

        if (Schema::hasTable('website_audit_runs') && ! Schema::hasColumn('website_audit_runs', 'seo_site_id')) {
            Schema::table('website_audit_runs', function (Blueprint $table): void {
                $table->unsignedBigInteger('seo_site_id')->nullable()->after('agency_project_id');
                $table->index('seo_site_id', 'website_audit_runs_seo_site_id_index');
            });
        }

        if (! Schema::hasTable('plans') || ! Schema::hasColumn('plans', 'permissions')) {
            return;
        }

        $plans = DB::table('plans')->select('id', 'slug', 'permissions')->get();

        foreach ($plans as $plan) {
            $permissions = json_decode((string) $plan->permissions, true);
            if (! is_array($permissions)) {
                $permissions = [];
            }

            if (array_key_exists('seo_sites_max', $permissions)) {
                $max = (int) $permissions['seo_sites_max'];
                if ($max < 1) {
                    $permissions['seo_sites_max'] = SeoPlanLimits::FREE_SITES;
                    DB::table('plans')->where('id', $plan->id)->update([
                        'permissions' => json_encode($permissions),
                        'updated_at' => now(),
                    ]);
                }

                continue;
            }

            $defaults = SeoPlanLimits::defaultsForPlanSlug((string) ($plan->slug ?? ''));
            $permissions['seo_sites_max'] = (int) ($defaults['seo_sites_max'] ?? SeoPlanLimits::FREE_SITES);

            DB::table('plans')->where('id', $plan->id)->update([
                'permissions' => json_encode($permissions),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('website_audit_runs') && Schema::hasColumn('website_audit_runs', 'seo_site_id')) {
            Schema::table('website_audit_runs', function (Blueprint $table): void {
                $table->dropIndex('website_audit_runs_seo_site_id_index');
                $table->dropColumn('seo_site_id');
            });
        }

        Schema::dropIfExists('seo_sites');
    }
};
