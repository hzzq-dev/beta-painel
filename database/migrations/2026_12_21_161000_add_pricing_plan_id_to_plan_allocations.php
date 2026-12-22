<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('plan_allocations') && ! Schema::hasColumn('plan_allocations', 'pricing_plan_id')) {
            Schema::table('plan_allocations', function (Blueprint $table) {
                $table->foreignId('pricing_plan_id')
                    ->nullable()
                    ->after('plan_proposal_id')
                    ->constrained('pricing_plans')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('plan_allocations') && Schema::hasColumn('plan_allocations', 'pricing_plan_id')) {
            Schema::table('plan_allocations', function (Blueprint $table) {
                $table->dropConstrainedForeignId('pricing_plan_id');
            });
        }
    }
};
