<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('module_settings') && ! Schema::hasColumn('module_settings', 'value')) {
            Schema::table('module_settings', function (Blueprint $table) {
                $table->text('value')->nullable()->after('is_enabled');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('module_settings') && Schema::hasColumn('module_settings', 'value')) {
            Schema::table('module_settings', function (Blueprint $table) {
                $table->dropColumn('value');
            });
        }
    }
};
