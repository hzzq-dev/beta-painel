<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('invoicing_types')) {
            Schema::create('invoicing_types', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120)->unique();
                $table->string('color', 30)->default('primary');
                $table->boolean('counts_for_goal')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('insertion_orders') && ! Schema::hasColumn('insertion_orders', 'invoicing_type_id')) {
            Schema::table('insertion_orders', function (Blueprint $table) {
                $table->foreignId('invoicing_type_id')
                    ->nullable()
                    ->after('billing_type')
                    ->constrained('invoicing_types')
                    ->nullOnDelete();
                $table->index('invoicing_type_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('insertion_orders') && Schema::hasColumn('insertion_orders', 'invoicing_type_id')) {
            Schema::table('insertion_orders', function (Blueprint $table) {
                $table->dropConstrainedForeignId('invoicing_type_id');
            });
        }

        Schema::dropIfExists('invoicing_types');
    }
};