<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('team_invitations')) {
            return;
        }

        Schema::table('team_invitations', function (Blueprint $table): void {
            if (! Schema::hasColumn('team_invitations', 'invited_user_id')) {
                $table->foreignId('invited_user_id')
                    ->nullable()
                    ->after('invited_by_user_id')
                    ->constrained('users')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('team_invitations')) {
            return;
        }

        Schema::table('team_invitations', function (Blueprint $table): void {
            if (Schema::hasColumn('team_invitations', 'invited_user_id')) {
                $table->dropConstrainedForeignId('invited_user_id');
            }
        });
    }
};