<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase 3: Create centralized audit_logs table and add actor/IP audit columns
     * to wallet_transactions for financial ledger traceability.
     */
    public function up(): void
    {
        if (!Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('action', 100);
                $table->string('auditable_type', 191)->nullable();
                $table->unsignedBigInteger('auditable_id')->nullable();
                $table->json('old_values')->nullable();
                $table->json('new_values')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->string('user_agent', 500)->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['auditable_type', 'auditable_id'], 'audit_logs_auditable_index');
                $table->index(['actor_id', 'created_at'], 'audit_logs_actor_created_index');
                $table->index(['action', 'created_at'], 'audit_logs_action_created_index');
            });
        }

        if (Schema::hasTable('wallet_transactions')) {
            Schema::table('wallet_transactions', function (Blueprint $table) {
                if (!Schema::hasColumn('wallet_transactions', 'created_by')) {
                    $table->foreignId('created_by')->nullable()->after('reference_id')->constrained('users')->nullOnDelete();
                }
                if (!Schema::hasColumn('wallet_transactions', 'ip_address')) {
                    $table->string('ip_address', 45)->nullable()->after('created_by');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('wallet_transactions')) {
            Schema::table('wallet_transactions', function (Blueprint $table) {
                if (Schema::hasColumn('wallet_transactions', 'created_by')) {
                    $table->dropForeign(['created_by']);
                    $table->dropColumn('created_by');
                }
                if (Schema::hasColumn('wallet_transactions', 'ip_address')) {
                    $table->dropColumn('ip_address');
                }
            });
        }

        Schema::dropIfExists('audit_logs');
    }
};
