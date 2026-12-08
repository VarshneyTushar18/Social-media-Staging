<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\AppAgencyOnboarding\Support\AgencyProjectScope;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('social_accounts') && ! Schema::hasColumn('social_accounts', 'agency_project_id')) {
            Schema::table('social_accounts', function (Blueprint $table): void {
                $table->unsignedBigInteger('agency_project_id')->nullable()->after('created_by_user_id');
                $table->index(['created_by_user_id', 'agency_project_id'], 'social_accounts_owner_project_index');
                $table->index('agency_project_id', 'social_accounts_agency_project_id_index');
            });
        }

        if (Schema::hasTable('posts') && ! Schema::hasColumn('posts', 'agency_project_id')) {
            Schema::table('posts', function (Blueprint $table): void {
                $table->unsignedBigInteger('agency_project_id')->nullable()->after('user_id');
                $table->index(['user_id', 'agency_project_id'], 'posts_user_project_index');
                $table->index('agency_project_id', 'posts_agency_project_id_index');
            });
        }

        if (Schema::hasTable('publishing_campaigns') && ! Schema::hasColumn('publishing_campaigns', 'agency_project_id')) {
            Schema::table('publishing_campaigns', function (Blueprint $table): void {
                $table->unsignedBigInteger('agency_project_id')->nullable()->after('owner_user_id');
                $table->index(['owner_user_id', 'agency_project_id'], 'publishing_campaigns_owner_project_index');
            });
        }

        if (Schema::hasTable('publishing_labels') && ! Schema::hasColumn('publishing_labels', 'agency_project_id')) {
            Schema::table('publishing_labels', function (Blueprint $table): void {
                $table->unsignedBigInteger('agency_project_id')->nullable()->after('owner_user_id');
                $table->index(['owner_user_id', 'agency_project_id'], 'publishing_labels_owner_project_index');
            });
        }

        $this->backfillExistingRows();
    }

    public function down(): void
    {
        if (Schema::hasTable('social_accounts') && Schema::hasColumn('social_accounts', 'agency_project_id')) {
            Schema::table('social_accounts', function (Blueprint $table): void {
                $table->dropIndex('social_accounts_owner_project_index');
                $table->dropIndex('social_accounts_agency_project_id_index');
                $table->dropColumn('agency_project_id');
            });
        }

        if (Schema::hasTable('posts') && Schema::hasColumn('posts', 'agency_project_id')) {
            Schema::table('posts', function (Blueprint $table): void {
                $table->dropIndex('posts_user_project_index');
                $table->dropIndex('posts_agency_project_id_index');
                $table->dropColumn('agency_project_id');
            });
        }

        if (Schema::hasTable('publishing_campaigns') && Schema::hasColumn('publishing_campaigns', 'agency_project_id')) {
            Schema::table('publishing_campaigns', function (Blueprint $table): void {
                $table->dropIndex('publishing_campaigns_owner_project_index');
                $table->dropColumn('agency_project_id');
            });
        }

        if (Schema::hasTable('publishing_labels') && Schema::hasColumn('publishing_labels', 'agency_project_id')) {
            Schema::table('publishing_labels', function (Blueprint $table): void {
                $table->dropIndex('publishing_labels_owner_project_index');
                $table->dropColumn('agency_project_id');
            });
        }
    }

    protected function backfillExistingRows(): void
    {
        if (! Schema::hasTable('agency_projects')) {
            return;
        }

        $ownerIds = collect();

        if (Schema::hasTable('social_accounts') && Schema::hasColumn('social_accounts', 'agency_project_id')) {
            $ownerIds = $ownerIds->merge(
                DB::table('social_accounts')
                    ->whereNull('agency_project_id')
                    ->whereNotNull('created_by_user_id')
                    ->distinct()
                    ->pluck('created_by_user_id')
            );
        }

        if (Schema::hasTable('posts') && Schema::hasColumn('posts', 'agency_project_id')) {
            $ownerIds = $ownerIds->merge(
                DB::table('posts')
                    ->whereNull('agency_project_id')
                    ->whereNotNull('user_id')
                    ->distinct()
                    ->pluck('user_id')
            );
        }

        foreach ($ownerIds->unique()->filter() as $ownerId) {
            $projectId = AgencyProjectScope::defaultProjectIdForOwner((int) $ownerId);

            if ($projectId === null) {
                continue;
            }

            if (Schema::hasTable('social_accounts') && Schema::hasColumn('social_accounts', 'agency_project_id')) {
                DB::table('social_accounts')
                    ->whereNull('agency_project_id')
                    ->where('created_by_user_id', (int) $ownerId)
                    ->update(['agency_project_id' => $projectId]);
            }

            if (Schema::hasTable('posts') && Schema::hasColumn('posts', 'agency_project_id')) {
                DB::table('posts')
                    ->whereNull('agency_project_id')
                    ->where('user_id', (int) $ownerId)
                    ->update(['agency_project_id' => $projectId]);
            }

            if (Schema::hasTable('publishing_campaigns') && Schema::hasColumn('publishing_campaigns', 'agency_project_id')) {
                DB::table('publishing_campaigns')
                    ->whereNull('agency_project_id')
                    ->where('owner_user_id', (int) $ownerId)
                    ->update(['agency_project_id' => $projectId]);
            }

            if (Schema::hasTable('publishing_labels') && Schema::hasColumn('publishing_labels', 'agency_project_id')) {
                DB::table('publishing_labels')
                    ->whereNull('agency_project_id')
                    ->where('owner_user_id', (int) $ownerId)
                    ->update(['agency_project_id' => $projectId]);
            }
        }
    }
};