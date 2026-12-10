<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('insertion_order_items', function (Blueprint $table) {
            if (! Schema::hasColumn('insertion_order_items', 'delivery_channel')) {
                $table->string('delivery_channel', 20)->default('on_air')->after('pricing_model');
            }
        });

        Schema::table('insertion_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('insertion_orders', 'external_digital_net')) {
                $table->decimal('external_digital_net', 12, 2)->nullable()->after('external_products');
            }
        });
    }

    public function down(): void
    {
        Schema::table('insertion_order_items', function (Blueprint $table) {
            if (Schema::hasColumn('insertion_order_items', 'delivery_channel')) {
                $table->dropColumn('delivery_channel');
            }
        });

        Schema::table('insertion_orders', function (Blueprint $table) {
            if (Schema::hasColumn('insertion_orders', 'external_digital_net')) {
                $table->dropColumn('external_digital_net');
            }
        });
    }
};
