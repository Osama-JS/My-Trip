<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('live_presences', function (Blueprint $table) {
            $table->id();
            $table->string('session_key', 120)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('channel', 16)->default('web')->index();
            $table->string('visitor_type', 24)->default('guest')->index();
            $table->string('device_type', 20)->default('desktop');
            $table->string('platform', 40)->nullable();
            $table->string('browser', 50)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('current_path', 255)->nullable();
            $table->string('page_label', 120)->nullable();
            $table->string('http_method', 10)->default('GET');
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_seen_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('live_presences');
    }
};
