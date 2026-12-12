<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users') || Schema::hasColumn('users', 'signup_account_type')) {
            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->string('signup_account_type', 32)->default('agency')->after('team_provisioned_member');
            $table->index('signup_account_type', 'users_signup_account_type_index');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('users') || ! Schema::hasColumn('users', 'signup_account_type')) {
            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex('users_signup_account_type_index');
            $table->dropColumn('signup_account_type');
        });
    }
};