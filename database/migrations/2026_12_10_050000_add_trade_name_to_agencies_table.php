<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('agencies', 'trade_name')) {
            Schema::table('agencies', function (Blueprint $table) {
                $table->string('trade_name')->nullable()->after('name');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('agencies', 'trade_name')) {
            Schema::table('agencies', function (Blueprint $table) {
                $table->dropColumn('trade_name');
            });
        }
    }
};
