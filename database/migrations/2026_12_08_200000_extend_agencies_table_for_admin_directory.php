<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('agencies')) {
            return;
        }

        Schema::table('agencies', function (Blueprint $table): void {
            if (! Schema::hasColumn('agencies', 'is_internal')) {
                $table->boolean('is_internal')->default(false)->after('owner_user_id');
            }

            if (! Schema::hasColumn('agencies', 'status')) {
                $table->string('status', 32)->default('active')->after('is_internal');
            }

            if (! Schema::hasColumn('agencies', 'suspended_at')) {
                $table->timestamp('suspended_at')->nullable()->after('status');
            }

            if (! Schema::hasColumn('agencies', 'suspend_reason')) {
                $table->string('suspend_reason', 64)->nullable()->after('suspended_at');
            }

            if (! Schema::hasColumn('agencies', 'suspend_note')) {
                $table->text('suspend_note')->nullable()->after('suspend_reason');
            }

            if (! Schema::hasColumn('agencies', 'last_active_at')) {
                $table->timestamp('last_active_at')->nullable()->after('suspend_note');
            }

            if (! Schema::hasColumn('agencies', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        if (Schema::hasColumn('agencies', 'is_internal')) {
            $emails = collect(config('admin_agencies.platform_owner_emails', []))
                ->filter(fn ($email) => is_string($email) && trim($email) !== '')
                ->map(fn ($email) => strtolower(trim($email)))
                ->values()
                ->all();

            if ($emails !== [] && Schema::hasTable('users')) {
                $ownerIds = DB::table('users')
                    ->whereIn(DB::raw('LOWER(email)'), $emails)
                    ->pluck('id');

                if ($ownerIds->isNotEmpty()) {
                    DB::table('agencies')
                        ->whereIn('owner_user_id', $ownerIds)
                        ->update(['is_internal' => true]);
                }
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('agencies')) {
            return;
        }

        Schema::table('agencies', function (Blueprint $table): void {
            foreach (['deleted_at', 'last_active_at', 'suspend_note', 'suspend_reason', 'suspended_at', 'status', 'is_internal'] as $column) {
                if (Schema::hasColumn('agencies', $column)) {
                    if ($column === 'deleted_at') {
                        $table->dropSoftDeletes();
                    } else {
                        $table->dropColumn($column);
                    }
                }
            }
        });
    }
};