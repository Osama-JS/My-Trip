<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('wallet_top_ups')) {
            return;
        }

        Schema::create('wallet_top_ups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('wallet_id')->constrained('wallets')->restrictOnDelete();
            $table->string('reference', 64)->unique();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 10)->default('SAR');
            $table->string('payment_gateway', 40)->nullable();
            $table->string('payment_method', 40)->nullable();
            $table->string('status', 30)->default('pending'); // pending, paid, failed, cancelled
            $table->timestamp('credited_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'status']);
            $table->index(['wallet_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_top_ups');
    }
};
