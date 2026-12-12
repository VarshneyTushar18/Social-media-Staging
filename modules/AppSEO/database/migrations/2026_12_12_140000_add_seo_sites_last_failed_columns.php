<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('seo_sites')) {
            return;
        }

        Schema::table('seo_sites', function (Blueprint $table): void {
            if (! Schema::hasColumn('seo_sites', 'last_failed_at')) {
                $table->timestamp('last_failed_at')->nullable()->after('cap_skipped_at');
            }
            if (! Schema::hasColumn('seo_sites', 'last_error')) {
                $table->string('last_error', 255)->nullable()->after('last_failed_at');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('seo_sites')) {
            return;
        }

        Schema::table('seo_sites', function (Blueprint $table): void {
            if (Schema::hasColumn('seo_sites', 'last_error')) {
                $table->dropColumn('last_error');
            }
            if (Schema::hasColumn('seo_sites', 'last_failed_at')) {
                $table->dropColumn('last_failed_at');
            }
        });
    }
};