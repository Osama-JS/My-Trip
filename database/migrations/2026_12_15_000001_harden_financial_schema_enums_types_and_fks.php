<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase 1: Fix restrictive ENUMs (tap, tickets_sent, confirmed, quadruple),
     * enforce financial decimal precision, add wallets.user_id UNIQUE,
     * convert financial ON DELETE CASCADE -> RESTRICT, and add SoftDeletes.
     */
    public function up(): void
    {
        // 1. Add SoftDeletes (deleted_at) to core/financial tables (works on both MySQL & SQLite)
        foreach (['users', 'bookings', 'hotel_bookings', 'trip_bookings', 'bank_accounts'] as $tableName) {
            if (Schema::hasTable($tableName) && !Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->softDeletes();
                });
            }
        }

        // MySQL-specific column & FK alterations (skipped cleanly on SQLite in-memory tests)
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        // 2. Convert restrictive ENUM columns to flexible VARCHAR(40/50)
        if (Schema::hasTable('payments')) {
            DB::statement("ALTER TABLE `payments` MODIFY `payment_gateway` VARCHAR(50) NOT NULL DEFAULT 'hyperpay'");
            DB::statement("ALTER TABLE `payments` MODIFY `status` VARCHAR(40) NOT NULL DEFAULT 'pending'");
        }

        if (Schema::hasTable('trip_bookings')) {
            DB::statement("ALTER TABLE `trip_bookings` MODIFY `booking_state` VARCHAR(40) NOT NULL DEFAULT 'awaiting_payment'");
            DB::statement("ALTER TABLE `trip_bookings` MODIFY `status` VARCHAR(40) NOT NULL DEFAULT 'pending'");
            DB::statement("ALTER TABLE `trip_bookings` MODIFY `occupancy` VARCHAR(40) NULL DEFAULT NULL");
        }

        if (Schema::hasTable('hotel_bookings')) {
            DB::statement("ALTER TABLE `hotel_bookings` MODIFY `status` VARCHAR(40) NOT NULL DEFAULT 'pending'");
        }

        if (Schema::hasTable('booking_fees')) {
            DB::statement("UPDATE `booking_fees` SET `status` = 'in_progress' WHERE `status` = 'in_procees'");
            DB::statement("ALTER TABLE `booking_fees` MODIFY `status` VARCHAR(40) NOT NULL DEFAULT 'un_paid'");
        }

        // 3. Fix trips data types: tickets (TEXT -> INT UNSIGNED), profit/margin (DOUBLE -> DECIMAL), price (DECIMAL(8,2) -> DECIMAL(12,2))
        if (Schema::hasTable('trips')) {
            // Defensively sanitize non-numeric or blank tickets before integer conversion
            DB::statement("UPDATE `trips` SET `tickets` = NULL WHERE `tickets` IS NULL OR TRIM(`tickets`) = '' OR `tickets` NOT REGEXP '^[0-9]+$'");
            DB::statement("ALTER TABLE `trips` MODIFY `tickets` INT UNSIGNED NULL DEFAULT NULL");
            DB::statement("ALTER TABLE `trips` MODIFY `price` DECIMAL(12,2) NULL DEFAULT NULL");
            DB::statement("ALTER TABLE `trips` MODIFY `price_before_discount` DECIMAL(12,2) NULL DEFAULT NULL");
            DB::statement("ALTER TABLE `trips` MODIFY `profit` DECIMAL(12,2) NOT NULL DEFAULT 0.00");
            DB::statement("ALTER TABLE `trips` MODIFY `percentage_profit_margin` DECIMAL(5,2) NOT NULL DEFAULT 0.00");
        }

        // 4. Standardize ISO-4217 currency columns to CHAR(3)
        foreach (['payments', 'wallets', 'flight_bookings', 'bookings', 'hotel_bookings'] as $tbl) {
            if (Schema::hasTable($tbl) && Schema::hasColumn($tbl, 'currency')) {
                DB::statement("UPDATE `{$tbl}` SET `currency` = LEFT(UPPER(COALESCE(NULLIF(TRIM(`currency`), ''), 'SAR')), 3)");
                DB::statement("ALTER TABLE `{$tbl}` MODIFY `currency` CHAR(3) NOT NULL DEFAULT 'SAR'");
            }
        }

        // 5. Enforce UNIQUE(user_id) on wallets (only if no duplicate wallets exist)
        if (Schema::hasTable('wallets') && !$this->indexExists('wallets', 'wallets_user_id_unique')) {
            $dups = DB::select("SELECT user_id FROM wallets GROUP BY user_id HAVING COUNT(*) > 1 LIMIT 1");
            if (empty($dups)) {
                DB::statement("ALTER TABLE `wallets` ADD UNIQUE INDEX `wallets_user_id_unique` (`user_id`)");
            }
        }

        // 6. Convert dangerous ON DELETE CASCADE -> ON DELETE RESTRICT on financial & accounting FKs
        $financialFks = [
            ['payments', 'user_id', 'users', 'id'],
            ['payments', 'trip_booking_id', 'trip_bookings', 'id'],
            ['wallets', 'user_id', 'users', 'id'],
            ['wallet_transactions', 'wallet_id', 'wallets', 'id'],
            ['bookings', 'user_id', 'users', 'id'],
            ['flight_bookings', 'user_id', 'users', 'id'],
            ['flight_bookings', 'booking_id', 'bookings', 'id'],
            ['hotel_bookings', 'user_id', 'users', 'id'],
            ['trip_bookings', 'user_id', 'users', 'id'],
            ['trip_bookings', 'trip_id', 'trips', 'id'],
            ['bank_transfers', 'user_id', 'users', 'id'],
            ['bank_transfers', 'trip_booking_id', 'trip_bookings', 'id'],
            ['booking_histories', 'trip_booking_id', 'trip_bookings', 'id'],
            ['booking_fees', 'trip_booking_id', 'trip_bookings', 'id'],
            ['booking_passengers', 'booking_id', 'bookings', 'id'],
            ['booking_passengers', 'hotel_booking_id', 'hotel_bookings', 'id'],
            ['booking_passengers', 'trip_booking_id', 'trip_bookings', 'id'],
        ];

        foreach ($financialFks as [$table, $column, $refTable, $refCol]) {
            $this->changeForeignKeyDeleteRule($table, $column, $refTable, $refCol, 'RESTRICT');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            $financialFks = [
                ['payments', 'user_id', 'users', 'id'],
                ['payments', 'trip_booking_id', 'trip_bookings', 'id'],
                ['wallets', 'user_id', 'users', 'id'],
                ['wallet_transactions', 'wallet_id', 'wallets', 'id'],
                ['bookings', 'user_id', 'users', 'id'],
                ['flight_bookings', 'user_id', 'users', 'id'],
                ['flight_bookings', 'booking_id', 'bookings', 'id'],
                ['hotel_bookings', 'user_id', 'users', 'id'],
                ['trip_bookings', 'user_id', 'users', 'id'],
                ['trip_bookings', 'trip_id', 'trips', 'id'],
                ['bank_transfers', 'user_id', 'users', 'id'],
                ['bank_transfers', 'trip_booking_id', 'trip_bookings', 'id'],
                ['booking_histories', 'trip_booking_id', 'trip_bookings', 'id'],
                ['booking_fees', 'trip_booking_id', 'trip_bookings', 'id'],
                ['booking_passengers', 'booking_id', 'bookings', 'id'],
                ['booking_passengers', 'hotel_booking_id', 'hotel_bookings', 'id'],
                ['booking_passengers', 'trip_booking_id', 'trip_bookings', 'id'],
            ];

            foreach ($financialFks as [$table, $column, $refTable, $refCol]) {
                $this->changeForeignKeyDeleteRule($table, $column, $refTable, $refCol, 'CASCADE');
            }

            if (Schema::hasTable('wallets') && $this->indexExists('wallets', 'wallets_user_id_unique')) {
                DB::statement("ALTER TABLE `wallets` DROP INDEX `wallets_user_id_unique`");
            }
        }

        foreach (['users', 'bookings', 'hotel_bookings', 'trip_bookings', 'bank_accounts'] as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropSoftDeletes();
                });
            }
        }
    }

    protected function indexExists(string $table, string $indexName): bool
    {
        $db = DB::connection()->getDatabaseName();
        $rows = DB::select(
            "SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1",
            [$db, $table, $indexName]
        );
        return !empty($rows);
    }

    protected function changeForeignKeyDeleteRule(string $table, string $column, string $refTable, string $refCol, string $deleteRule): void
    {
        if (!Schema::hasTable($table) || !Schema::hasColumn($table, $column) || !Schema::hasTable($refTable)) {
            return;
        }

        $db = DB::connection()->getDatabaseName();
        $fks = DB::select(
            "SELECT k.CONSTRAINT_NAME, r.DELETE_RULE
             FROM information_schema.KEY_COLUMN_USAGE k
             JOIN information_schema.REFERENTIAL_CONSTRAINTS r
               ON k.CONSTRAINT_NAME = r.CONSTRAINT_NAME AND k.TABLE_SCHEMA = r.CONSTRAINT_SCHEMA
             WHERE k.TABLE_SCHEMA = ? AND k.TABLE_NAME = ? AND k.COLUMN_NAME = ? AND k.REFERENCED_TABLE_NAME = ?",
            [$db, $table, $column, $refTable]
        );

        foreach ($fks as $fk) {
            if (strtoupper($fk->DELETE_RULE) === strtoupper($deleteRule)) {
                continue;
            }
            $name = $fk->CONSTRAINT_NAME;
            DB::statement("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$name}`");
            DB::statement("ALTER TABLE `{$table}` ADD CONSTRAINT `{$name}` FOREIGN KEY (`{$column}`) REFERENCES `{$refTable}` (`{$refCol}`) ON DELETE {$deleteRule} ON UPDATE RESTRICT");
        }
    }
};
