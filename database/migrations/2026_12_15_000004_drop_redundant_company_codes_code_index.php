<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql' || !Schema::hasTable('company_codes')) {
            return;
        }

        if ($this->indexExists('company_codes', 'company_codes_code_index')
            && $this->indexExists('company_codes', 'company_codes_code_unique')) {
            DB::statement("ALTER TABLE `company_codes` DROP INDEX `company_codes_code_index`");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql' || !Schema::hasTable('company_codes')) {
            return;
        }

        if (!$this->indexExists('company_codes', 'company_codes_code_index')) {
            DB::statement("ALTER TABLE `company_codes` ADD INDEX `company_codes_code_index` (`code`)");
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
};
