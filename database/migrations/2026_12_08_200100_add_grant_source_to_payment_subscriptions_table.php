<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('payment_subscriptions')) {
            return;
        }

        if (! Schema::hasColumn('payment_subscriptions', 'grant_source')) {
            Schema::table('payment_subscriptions', function (Blueprint $table): void {
                $table->string('grant_source', 32)->nullable()->after('source');
                $table->index('grant_source', 'payment_subscriptions_grant_source_index');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('payment_subscriptions') || ! Schema::hasColumn('payment_subscriptions', 'grant_source')) {
            return;
        }

        Schema::table('payment_subscriptions', function (Blueprint $table): void {
            $table->dropIndex('payment_subscriptions_grant_source_index');
            $table->dropColumn('grant_source');
        });
    }
};