<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('credit_requests')) {
            return;
        }

        Schema::create('credit_requests', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('requester_user_id');
            $table->unsignedBigInteger('workspace_owner_user_id');
            $table->unsignedBigInteger('team_id')->nullable();
            $table->unsignedInteger('amount');
            $table->text('message')->nullable();
            $table->string('status', 20)->default('pending');
            $table->timestamps();

            $table->index(['workspace_owner_user_id', 'status'], 'credit_requests_owner_status_index');
            $table->index(['requester_user_id', 'status'], 'credit_requests_requester_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_requests');
    }
};