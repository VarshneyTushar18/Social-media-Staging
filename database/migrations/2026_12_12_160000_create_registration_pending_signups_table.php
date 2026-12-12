<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('registration_pending_signups')) {
            return;
        }

        Schema::create('registration_pending_signups', function (Blueprint $table): void {
            $table->id();
            $table->string('email');
            $table->string('token', 64)->unique();
            $table->string('otp_hash');
            $table->longText('payload');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->index(['email', 'expires_at'], 'registration_pending_signups_email_expires_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_pending_signups');
    }
};