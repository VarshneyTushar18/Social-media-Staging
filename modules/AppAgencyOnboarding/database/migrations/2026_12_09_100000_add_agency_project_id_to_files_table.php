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
        if (! Schema::hasTable('files')) {
            return;
        }

        if (! Schema::hasColumn('files', 'agency_project_id')) {
            Schema::table('files', function (Blueprint $table): void {
                $table->unsignedBigInteger('agency_project_id')->nullable()->after('team_id');
                $table->index(['owner_user_id', 'agency_project_id'], 'files_owner_project_index');
                $table->index('agency_project_id', 'files_agency_project_id_index');
            });
        }

        $this->backfillFiles();
    }

    public function down(): void
    {
        if (! Schema::hasTable('files') || ! Schema::hasColumn('files', 'agency_project_id')) {
            return;
        }

        Schema::table('files', function (Blueprint $table): void {
            $table->dropIndex('files_owner_project_index');
            $table->dropIndex('files_agency_project_id_index');
            $table->dropColumn('agency_project_id');
        });
    }

    protected function backfillFiles(): void
    {
        if (! Schema::hasColumn('files', 'agency_project_id')) {
            return;
        }

        if (Schema::hasTable('teams') && Schema::hasColumn('teams', 'agency_project_id')) {
            $pairs = DB::table('files')
                ->join('teams', 'files.team_id', '=', 'teams.id')
                ->whereNull('files.agency_project_id')
                ->whereNotNull('files.team_id')
                ->whereNotNull('teams.agency_project_id')
                ->select('files.id', 'teams.agency_project_id')
                ->get();

            foreach ($pairs as $row) {
                DB::table('files')
                    ->where('id', $row->id)
                    ->update(['agency_project_id' => (int) $row->agency_project_id]);
            }
        }

        if (! Schema::hasTable('agency_projects')) {
            return;
        }

        $ownerIds = DB::table('files')
            ->whereNull('agency_project_id')
            ->distinct()
            ->pluck('owner_user_id');

        foreach ($ownerIds as $ownerId) {
            $projectId = AgencyProjectScope::defaultProjectIdForOwner((int) $ownerId);

            if ($projectId === null) {
                continue;
            }

            DB::table('files')
                ->whereNull('agency_project_id')
                ->where('owner_user_id', (int) $ownerId)
                ->update(['agency_project_id' => $projectId]);
        }
    }
};