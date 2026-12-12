<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_audit_url_cache', function (Blueprint $table): void {
            $table->id();
            $table->string('url_hash', 64)->unique();
            $table->string('normalized_url', 2048);
            $table->json('public_payload');
            $table->timestamp('expires_at');
            $table->timestamp('created_at')->nullable();
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_audit_url_cache');
    }
};