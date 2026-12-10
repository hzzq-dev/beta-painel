<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commercial_formats', function (Blueprint $table) {
            if (! Schema::hasColumn('commercial_formats', 'unit_type')) {
                $table->string('unit_type', 30)->default('insercao')->after('name');
            }
        });

        Schema::table('insertion_order_items', function (Blueprint $table) {
            if (! Schema::hasColumn('insertion_order_items', 'pricing_model')) {
                $table->string('pricing_model', 20)->default('insercao')->after('placement');
            }
            if (! Schema::hasColumn('insertion_order_items', 'impressions')) {
                $table->unsignedBigInteger('impressions')->nullable()->after('pricing_model');
            }
            if (! Schema::hasColumn('insertion_order_items', 'start_date')) {
                $table->date('start_date')->nullable()->after('impressions');
            }
            if (! Schema::hasColumn('insertion_order_items', 'end_date')) {
                $table->date('end_date')->nullable()->after('start_date');
            }
        });
    }

    public function down(): void
    {
        Schema::table('insertion_order_items', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['pricing_model', 'impressions', 'start_date', 'end_date'],
                fn (string $c): bool => Schema::hasColumn('insertion_order_items', $c),
            ));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
