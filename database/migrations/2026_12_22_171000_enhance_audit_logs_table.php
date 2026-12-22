<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            if (!Schema::hasColumn('audit_logs', 'table_name')) {
                $table->string('table_name', 100)->nullable()->index()->after('auditable_type');
            }
            if (!Schema::hasColumn('audit_logs', 'http_method')) {
                $table->string('http_method', 10)->nullable()->after('ip_address');
            }
            if (!Schema::hasColumn('audit_logs', 'url')) {
                $table->string('url', 500)->nullable()->after('http_method');
            }
            if (!Schema::hasColumn('audit_logs', 'description')) {
                $table->string('description', 255)->nullable()->after('action');
            }
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $cols = array_filter(
                ['table_name', 'http_method', 'url', 'description'],
                fn ($c) => Schema::hasColumn('audit_logs', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
