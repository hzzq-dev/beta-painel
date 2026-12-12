<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('plan_products')) {
            return;
        }

        if (! Schema::hasColumn('plan_products', 'ready_slides')) {
            Schema::table('plan_products', function (Blueprint $table): void {
                $table->longText('ready_slides')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('plan_products')) {
            return;
        }

        if (Schema::hasColumn('plan_products', 'ready_slides')) {
            Schema::table('plan_products', function (Blueprint $table): void {
                $table->dropColumn('ready_slides');
            });
        }
    }
};