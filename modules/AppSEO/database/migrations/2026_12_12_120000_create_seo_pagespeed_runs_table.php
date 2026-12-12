<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('seo_pagespeed_runs')) {
            return;
        }

        Schema::create('seo_pagespeed_runs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('actor_user_id');
            $table->unsignedBigInteger('owner_user_id');
            $table->unsignedBigInteger('agency_project_id')->nullable();
            $table->string('url', 2048);
            $table->unsignedSmallInteger('mobile_score')->nullable();
            $table->unsignedSmallInteger('desktop_score')->nullable();
            $table->json('reports');
            $table->timestamps();

            $table->index(['actor_user_id', 'created_at'], 'seo_psi_actor_created_idx');
            $table->index(['owner_user_id', 'created_at'], 'seo_psi_owner_created_idx');
            $table->index(['agency_project_id', 'actor_user_id'], 'seo_psi_project_actor_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_pagespeed_runs');
    }
};
