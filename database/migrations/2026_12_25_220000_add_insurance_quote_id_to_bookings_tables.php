<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('bookings') && !Schema::hasColumn('bookings', 'insurance_quote_id')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->foreignId('insurance_quote_id')
                    ->nullable()
                    ->after('insurance_policy_id')
                    ->constrained('insurance_quotes')
                    ->nullOnDelete();
            });
        }

        if (Schema::hasTable('hotel_bookings') && !Schema::hasColumn('hotel_bookings', 'insurance_quote_id')) {
            Schema::table('hotel_bookings', function (Blueprint $table) {
                $table->foreignId('insurance_quote_id')
                    ->nullable()
                    ->after('insurance_policy_id')
                    ->constrained('insurance_quotes')
                    ->nullOnDelete();
            });
        }

        if (Schema::hasTable('trip_bookings') && !Schema::hasColumn('trip_bookings', 'insurance_quote_id')) {
            Schema::table('trip_bookings', function (Blueprint $table) {
                $table->foreignId('insurance_quote_id')
                    ->nullable()
                    ->after('insurance_policy_id')
                    ->constrained('insurance_quotes')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (['bookings', 'hotel_bookings', 'trip_bookings'] as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'insurance_quote_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropForeign(['insurance_quote_id']);
                    $table->dropColumn('insurance_quote_id');
                });
            }
        }
    }
};
