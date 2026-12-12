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
        if (! Schema::hasTable('teams')) {
            return;
        }

        if (! Schema::hasColumn('teams', 'agency_project_id')) {
            Schema::table('teams', function (Blueprint $table): void {
                $table->unsignedBigInteger('agency_project_id')->nullable()->after('owner_user_id');
                $table->index(['owner_user_id', 'agency_project_id'], 'teams_owner_project_index');
                $table->index('agency_project_id', 'teams_agency_project_id_index');
            });
        }

        $this->backfillTeams();
    }

    public function down(): void
    {
        if (! Schema::hasTable('teams') || ! Schema::hasColumn('teams', 'agency_project_id')) {
            return;
        }

        Schema::table('teams', function (Blueprint $table): void {
            $table->dropIndex('teams_owner_project_index');
            $table->dropIndex('teams_agency_project_id_index');
            $table->dropColumn('agency_project_id');
        });
    }

    protected function backfillTeams(): void
    {
        if (! Schema::hasTable('agency_projects') || ! Schema::hasColumn('teams', 'agency_project_id')) {
            return;
        }

        $ownerIds = DB::table('teams')
            ->whereNull('agency_project_id')
            ->whereNotNull('owner_user_id')
            ->distinct()
            ->pluck('owner_user_id');

        foreach ($ownerIds as $ownerId) {
            $projectId = AgencyProjectScope::primaryProjectIdForOwner((int) $ownerId);

            if ($projectId === null) {
                continue;
            }

            DB::table('teams')
                ->whereNull('agency_project_id')
                ->where('owner_user_id', (int) $ownerId)
                ->update(['agency_project_id' => $projectId]);
        }
    }
};