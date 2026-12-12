<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('credit_usage_logs')) {
            return;
        }

        Schema::table('credit_usage_logs', function (Blueprint $table): void {
            if (! Schema::hasColumn('credit_usage_logs', 'entry_type')) {
                $table->string('entry_type', 20)->default('charge')->after('action_key');
            }
            if (! Schema::hasColumn('credit_usage_logs', 'related_usage_log_id')) {
                $table->unsignedBigInteger('related_usage_log_id')->nullable()->after('entry_type');
            }
            if (! Schema::hasColumn('credit_usage_logs', 'idempotency_key')) {
                $table->string('idempotency_key', 64)->nullable()->after('related_usage_log_id');
            }
            if (! Schema::hasColumn('credit_usage_logs', 'ai_provider')) {
                $table->string('ai_provider', 64)->nullable()->after('metadata');
            }
            if (! Schema::hasColumn('credit_usage_logs', 'ai_model')) {
                $table->string('ai_model', 120)->nullable()->after('ai_provider');
            }
            if (! Schema::hasColumn('credit_usage_logs', 'input_tokens')) {
                $table->unsignedInteger('input_tokens')->nullable()->after('ai_model');
            }
            if (! Schema::hasColumn('credit_usage_logs', 'output_tokens')) {
                $table->unsignedInteger('output_tokens')->nullable()->after('input_tokens');
            }
            if (! Schema::hasColumn('credit_usage_logs', 'estimated_usd_cost')) {
                $table->decimal('estimated_usd_cost', 12, 6)->nullable()->after('output_tokens');
            }
        });

        if (Schema::hasColumn('credit_usage_logs', 'idempotency_key')) {
            Schema::table('credit_usage_logs', function (Blueprint $table): void {
                $table->unique(['user_id', 'idempotency_key'], 'credit_usage_logs_user_idempotency_unique');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('credit_usage_logs')) {
            return;
        }

        Schema::table('credit_usage_logs', function (Blueprint $table): void {
            if (Schema::hasColumn('credit_usage_logs', 'idempotency_key')) {
                $table->dropUnique('credit_usage_logs_user_idempotency_unique');
            }
            foreach (['estimated_usd_cost', 'output_tokens', 'input_tokens', 'ai_model', 'ai_provider', 'idempotency_key', 'related_usage_log_id', 'entry_type'] as $column) {
                if (Schema::hasColumn('credit_usage_logs', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};