<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('agencies')) {
            return;
        }

        Schema::create('agencies', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 255);
            $table->unsignedBigInteger('owner_user_id');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->unique('owner_user_id', 'agencies_owner_user_id_unique');
            $table->index('name', 'agencies_name_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agencies');
    }
};