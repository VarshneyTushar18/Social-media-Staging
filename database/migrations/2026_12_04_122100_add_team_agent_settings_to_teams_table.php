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

        Schema::table('teams', function (Blueprint $table): void {
            if (! Schema::hasColumn('teams', 'enabled_agents')) {
                $table->json('enabled_agents')->nullable()->after('enabled_modules');
            }

            if (! Schema::hasColumn('teams', 'enabled_agent_features')) {
                $table->json('enabled_agent_features')->nullable()->after('enabled_agents');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('teams')) {
            return;
        }

        Schema::table('teams', function (Blueprint $table): void {
            if (Schema::hasColumn('teams', 'enabled_agent_features')) {
                $table->dropColumn('enabled_agent_features');
            }

            if (Schema::hasColumn('teams', 'enabled_agents')) {
                $table->dropColumn('enabled_agents');
            }
        });
    }
};