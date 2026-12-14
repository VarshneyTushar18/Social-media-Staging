<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('teams')) {
            return;
        }

        Schema::disableForeignKeyConstraints();

        try {
            Schema::table('teams', function (Blueprint $table): void {
                if (Schema::hasColumn('teams', 'owner_user_id')) {
                    $table->dropUnique('teams_owner_user_id_unique');
                    $table->index('owner_user_id', 'teams_owner_user_id_index');
                }
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('teams')) {
            return;
        }

        Schema::table('teams', function (Blueprint $table): void {
            $table->unique('owner_user_id', 'teams_owner_user_id_unique');
        });
    }
};