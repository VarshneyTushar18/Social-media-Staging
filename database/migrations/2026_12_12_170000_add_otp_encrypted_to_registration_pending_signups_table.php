<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('registration_pending_signups') || Schema::hasColumn('registration_pending_signups', 'otp_encrypted')) {
            return;
        }

        Schema::table('registration_pending_signups', function (Blueprint $table): void {
            $table->text('otp_encrypted')->nullable()->after('otp_hash');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('registration_pending_signups') || ! Schema::hasColumn('registration_pending_signups', 'otp_encrypted')) {
            return;
        }

        Schema::table('registration_pending_signups', function (Blueprint $table): void {
            $table->dropColumn('otp_encrypted');
        });
    }
};
