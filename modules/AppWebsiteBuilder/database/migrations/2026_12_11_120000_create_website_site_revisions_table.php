<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('website_site_revisions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('website_site_id');
            $table->unsignedBigInteger('owner_user_id');
            $table->unsignedBigInteger('agency_project_id')->nullable();
            $table->string('trigger', 40);
            $table->json('generated_content');
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['website_site_id', 'created_at']);
            $table->index('owner_user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_site_revisions');
    }
};