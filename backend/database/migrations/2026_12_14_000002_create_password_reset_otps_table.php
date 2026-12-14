<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('password_reset_otps')) {
            return;
        }

        Schema::create('password_reset_otps', function (Blueprint $table) {
            $table->id();
            $table->string('email', 120)->index();
            $table->string('otp', 255);
            $table->timestamp('verified_at')->nullable();
            $table->dateTime('expires_at');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_otps');
    }
};
