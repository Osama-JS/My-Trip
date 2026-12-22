<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('permissions', function (Blueprint $table) {
            if (!Schema::hasColumn('permissions', 'group_key')) {
                $table->string('group_key', 64)->nullable()->index()->after('guard_name');
            }
            if (!Schema::hasColumn('permissions', 'group_label_ar')) {
                $table->string('group_label_ar', 120)->nullable()->after('group_key');
            }
            if (!Schema::hasColumn('permissions', 'group_label_en')) {
                $table->string('group_label_en', 120)->nullable()->after('group_label_ar');
            }
            if (!Schema::hasColumn('permissions', 'label_ar')) {
                $table->string('label_ar', 180)->nullable()->after('group_label_en');
            }
            if (!Schema::hasColumn('permissions', 'label_en')) {
                $table->string('label_en', 180)->nullable()->after('label_ar');
            }
            if (!Schema::hasColumn('permissions', 'sort_order')) {
                $table->unsignedInteger('sort_order')->default(0)->after('label_en');
            }
        });
    }

    public function down(): void
    {
        Schema::table('permissions', function (Blueprint $table) {
            $cols = array_filter(
                ['group_key', 'group_label_ar', 'group_label_en', 'label_ar', 'label_en', 'sort_order'],
                fn ($c) => Schema::hasColumn('permissions', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
