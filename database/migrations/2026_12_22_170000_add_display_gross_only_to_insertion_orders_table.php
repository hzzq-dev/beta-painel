<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('insertion_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('insertion_orders', 'display_gross_only')) {
                $table->boolean('display_gross_only')->default(false)->after('net_total');
            }
        });
    }

    public function down(): void
    {
        Schema::table('insertion_orders', function (Blueprint $table) {
            if (Schema::hasColumn('insertion_orders', 'display_gross_only')) {
                $table->dropColumn('display_gross_only');
            }
        });
    }
};
