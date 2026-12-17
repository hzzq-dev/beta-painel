<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plan_allocations', function (Blueprint $table) {
            if (! Schema::hasColumn('plan_allocations', 'pi_numbers')) {
                $table->string('pi_numbers', 120)->nullable()->after('campaign_name');
            }
            if (! Schema::hasColumn('plan_allocations', 'memo_from')) {
                $table->string('memo_from', 160)->default('Alexandre Gadret')->after('payment_terms');
            }
            if (! Schema::hasColumn('plan_allocations', 'memo_from_role')) {
                $table->string('memo_from_role', 120)->default('Presidente')->after('memo_from');
            }
            if (! Schema::hasColumn('plan_allocations', 'memo_to')) {
                $table->text('memo_to')->nullable()->after('memo_from_role');
            }
            if (! Schema::hasColumn('plan_allocations', 'periods')) {
                $table->json('periods')->nullable()->after('memo_to');
            }
        });

        Schema::table('plan_allocation_items', function (Blueprint $table) {
            if (! Schema::hasColumn('plan_allocation_items', 'period_index')) {
                $table->unsignedSmallInteger('period_index')->default(0)->after('plan_allocation_id');
            }
            if (! Schema::hasColumn('plan_allocation_items', 'period_label')) {
                $table->string('period_label', 120)->nullable()->after('period_index');
            }
        });
    }

    public function down(): void
    {
        Schema::table('plan_allocation_items', function (Blueprint $table) {
            foreach (['period_index', 'period_label'] as $col) {
                if (Schema::hasColumn('plan_allocation_items', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('plan_allocations', function (Blueprint $table) {
            foreach (['pi_numbers', 'memo_from', 'memo_from_role', 'memo_to', 'periods'] as $col) {
                if (Schema::hasColumn('plan_allocations', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
