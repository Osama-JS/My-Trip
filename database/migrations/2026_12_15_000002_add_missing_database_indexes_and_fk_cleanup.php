<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase 2: Add critical missing query indexes, drop redundant duplicate index on payments,
     * fix trip_rates.user_id type mismatch (INT -> BIGINT UNSIGNED), and link hotel log FKs.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        // 1. bookings indexes (+ UNIQUE on booking_reference if no duplicates exist)
        if (Schema::hasTable('bookings')) {
            $this->addUniqueOrIndex('bookings', 'booking_reference', 'bookings_booking_reference_unique', 'bookings_booking_reference_index');
            $this->addIndexIfMissing('bookings', 'bookings_pnr_code_index', '`pnr_code`');
            $this->addIndexIfMissing('bookings', 'bookings_user_status_created_index', '`user_id`, `status`, `created_at`');
            $this->addIndexIfMissing('bookings', 'bookings_status_ttl_index', '`status`, `ticketing_time_limit`');
        }

        // 2. hotel_bookings indexes (+ UNIQUE on reference_num if no non-null duplicates exist)
        if (Schema::hasTable('hotel_bookings')) {
            DB::statement("UPDATE `hotel_bookings` SET `reference_num` = NULL WHERE `reference_num` = ''");
            $this->addUniqueOrIndex('hotel_bookings', 'reference_num', 'hotel_bookings_reference_num_unique', 'hotel_bookings_reference_num_index');
            $this->addIndexIfMissing('hotel_bookings', 'hotel_bookings_supplier_conf_index', '`supplier_confirmation_num`');
            $this->addIndexIfMissing('hotel_bookings', 'hotel_bookings_user_status_created_index', '`user_id`, `status`, `created_at`');
            $this->addIndexIfMissing('hotel_bookings', 'hotel_bookings_status_created_index', '`status`, `created_at`');
        }

        // 3. trip_bookings composite indexes
        if (Schema::hasTable('trip_bookings')) {
            $this->addIndexIfMissing('trip_bookings', 'trip_bookings_user_status_created_index', '`user_id`, `status`, `created_at`');
            $this->addIndexIfMissing('trip_bookings', 'trip_bookings_company_state_index', '`company_id`, `booking_state`');
        }

        // 4. wallet_transactions indexes (speeds up creditOnce & wallet ledger queries)
        if (Schema::hasTable('wallet_transactions')) {
            $this->addIndexIfMissing('wallet_transactions', 'wallet_tx_wallet_created_index', '`wallet_id`, `created_at`');
            $this->addIndexIfMissing('wallet_transactions', 'wallet_tx_ref_type_id_type_index', '`reference_type`(100), `reference_id`, `type`');
        }

        // 5. users phone lookup index (OTP auth)
        if (Schema::hasTable('users')) {
            $this->addIndexIfMissing('users', 'users_phone_country_index', '`phone`(30), `country_code`');
        }

        // 6. bank_transfers & support_tickets status indexes
        if (Schema::hasTable('bank_transfers')) {
            $this->addIndexIfMissing('bank_transfers', 'bank_transfers_status_created_index', '`status`, `created_at`');
        }

        if (Schema::hasTable('support_tickets')) {
            $this->addIndexIfMissing('support_tickets', 'support_tickets_user_status_index', '`user_id`, `status`');
            $this->addIndexIfMissing('support_tickets', 'support_tickets_status_priority_index', '`status`, `priority`');
        }

        // 7. flight_api_logs & hotel_api_logs pruning/search indexes
        if (Schema::hasTable('flight_api_logs')) {
            $this->addIndexIfMissing('flight_api_logs', 'flight_api_logs_action_created_index', '`action`(50), `created_at`');
            $this->addIndexIfMissing('flight_api_logs', 'flight_api_logs_created_at_index', '`created_at`');
        }

        if (Schema::hasTable('hotel_api_logs')) {
            $this->addIndexIfMissing('hotel_api_logs', 'hotel_api_logs_booking_id_index', '`booking_id`');
            $this->addIndexIfMissing('hotel_api_logs', 'hotel_api_logs_action_created_index', '`action`(50), `created_at`');
            $this->addIndexIfMissing('hotel_api_logs', 'hotel_api_logs_created_at_index', '`created_at`');
            // Clean orphan booking_ids defensively and attach FK with SET NULL
            DB::statement("UPDATE `hotel_api_logs` l LEFT JOIN `hotel_bookings` h ON l.`booking_id` = h.`id` SET l.`booking_id` = NULL WHERE l.`booking_id` IS NOT NULL AND h.`id` IS NULL");
            $this->addForeignKeyIfMissing('hotel_api_logs', 'hotel_api_logs_booking_id_foreign', 'booking_id', 'hotel_bookings', 'id', 'SET NULL');
        }

        if (Schema::hasTable('hotel_search_logs') && Schema::hasColumn('hotel_search_logs', 'booking_id')) {
            $this->addIndexIfMissing('hotel_search_logs', 'hotel_search_logs_booking_id_index', '`booking_id`');
            DB::statement("UPDATE `hotel_search_logs` l LEFT JOIN `hotel_bookings` h ON l.`booking_id` = h.`id` SET l.`booking_id` = NULL WHERE l.`booking_id` IS NOT NULL AND h.`id` IS NULL");
            $this->addForeignKeyIfMissing('hotel_search_logs', 'hotel_search_logs_booking_id_foreign', 'booking_id', 'hotel_bookings', 'id', 'SET NULL');
        }

        // 8. Drop redundant duplicate index on payments.transaction_id & add standard morph index
        if (Schema::hasTable('payments')) {
            if ($this->indexExists('payments', 'payments_transaction_id_index') && $this->indexExists('payments', 'payments_transaction_id_unique')) {
                DB::statement("ALTER TABLE `payments` DROP INDEX `payments_transaction_id_index`");
            }
            $this->addIndexIfMissing('payments', 'payments_payable_type_id_index', '`payable_type`(100), `payable_id`');
        }

        // 9. Fix trip_rates.user_id type mismatch (signed INT -> BIGINT UNSIGNED + FK)
        if (Schema::hasTable('trip_rates') && Schema::hasColumn('trip_rates', 'user_id')) {
            DB::statement("UPDATE `trip_rates` SET `user_id` = NULL WHERE `user_id` IS NOT NULL AND `user_id` <= 0");
            DB::statement("ALTER TABLE `trip_rates` MODIFY `user_id` BIGINT UNSIGNED NULL DEFAULT NULL");
            DB::statement("UPDATE `trip_rates` r LEFT JOIN `users` u ON r.`user_id` = u.`id` SET r.`user_id` = NULL WHERE r.`user_id` IS NOT NULL AND u.`id` IS NULL");
            $this->addForeignKeyIfMissing('trip_rates', 'trip_rates_user_id_foreign', 'user_id', 'users', 'id', 'SET NULL');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $dropFks = [
            ['hotel_api_logs', 'hotel_api_logs_booking_id_foreign'],
            ['hotel_search_logs', 'hotel_search_logs_booking_id_foreign'],
            ['trip_rates', 'trip_rates_user_id_foreign'],
        ];
        foreach ($dropFks as [$t, $fk]) {
            if ($this->fkExists($t, $fk)) {
                DB::statement("ALTER TABLE `{$t}` DROP FOREIGN KEY `{$fk}`");
            }
        }

        $dropIdxs = [
            ['bookings', 'bookings_booking_reference_unique'],
            ['bookings', 'bookings_booking_reference_index'],
            ['bookings', 'bookings_pnr_code_index'],
            ['bookings', 'bookings_user_status_created_index'],
            ['bookings', 'bookings_status_ttl_index'],
            ['hotel_bookings', 'hotel_bookings_reference_num_unique'],
            ['hotel_bookings', 'hotel_bookings_reference_num_index'],
            ['hotel_bookings', 'hotel_bookings_supplier_conf_index'],
            ['hotel_bookings', 'hotel_bookings_user_status_created_index'],
            ['hotel_bookings', 'hotel_bookings_status_created_index'],
            ['trip_bookings', 'trip_bookings_user_status_created_index'],
            ['trip_bookings', 'trip_bookings_company_state_index'],
            ['wallet_transactions', 'wallet_tx_wallet_created_index'],
            ['wallet_transactions', 'wallet_tx_ref_type_id_type_index'],
            ['users', 'users_phone_country_index'],
            ['bank_transfers', 'bank_transfers_status_created_index'],
            ['support_tickets', 'support_tickets_user_status_index'],
            ['support_tickets', 'support_tickets_status_priority_index'],
            ['flight_api_logs', 'flight_api_logs_action_created_index'],
            ['flight_api_logs', 'flight_api_logs_created_at_index'],
            ['hotel_api_logs', 'hotel_api_logs_booking_id_index'],
            ['hotel_api_logs', 'hotel_api_logs_action_created_index'],
            ['hotel_api_logs', 'hotel_api_logs_created_at_index'],
            ['hotel_search_logs', 'hotel_search_logs_booking_id_index'],
            ['payments', 'payments_payable_type_id_index'],
        ];
        foreach ($dropIdxs as [$t, $idx]) {
            if ($this->indexExists($t, $idx)) {
                DB::statement("ALTER TABLE `{$t}` DROP INDEX `{$idx}`");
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

    protected function fkExists(string $table, string $fkName): bool
    {
        $db = DB::connection()->getDatabaseName();
        $rows = DB::select(
            "SELECT 1 FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? LIMIT 1",
            [$db, $table, $fkName]
        );
        return !empty($rows);
    }

    protected function addIndexIfMissing(string $table, string $indexName, string $columnsSql): void
    {
        if (!$this->indexExists($table, $indexName)) {
            DB::statement("ALTER TABLE `{$table}` ADD INDEX `{$indexName}` ({$columnsSql})");
        }
    }

    protected function addUniqueOrIndex(string $table, string $column, string $uniqueName, string $fallbackIndexName): void
    {
        if ($this->indexExists($table, $uniqueName) || $this->indexExists($table, $fallbackIndexName)) {
            return;
        }
        $dups = DB::select("SELECT `{$column}` FROM `{$table}` WHERE `{$column}` IS NOT NULL GROUP BY `{$column}` HAVING COUNT(*) > 1 LIMIT 1");
        if (empty($dups)) {
            DB::statement("ALTER TABLE `{$table}` ADD UNIQUE INDEX `{$uniqueName}` (`{$column}`)");
        } else {
            DB::statement("ALTER TABLE `{$table}` ADD INDEX `{$fallbackIndexName}` (`{$column}`)");
        }
    }

    protected function addForeignKeyIfMissing(string $table, string $fkName, string $column, string $refTable, string $refCol, string $onDelete): void
    {
        if (!$this->fkExists($table, $fkName) && Schema::hasTable($refTable)) {
            DB::statement("ALTER TABLE `{$table}` ADD CONSTRAINT `{$fkName}` FOREIGN KEY (`{$column}`) REFERENCES `{$refTable}` (`{$refCol}`) ON DELETE {$onDelete} ON UPDATE RESTRICT");
        }
    }
};
