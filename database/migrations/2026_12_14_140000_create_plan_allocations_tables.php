<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('plan_allocations')) {
            Schema::create('plan_allocations', function (Blueprint $table) {
                $table->id();
                $table->string('code', 40)->unique();
                $table->unsignedInteger('sequential_number')->default(1);
                $table->unsignedSmallInteger('reference_year')->default(2026);
                $table->string('title');
                $table->string('campaign_name')->nullable();
                $table->unsignedBigInteger('client_id')->nullable()->index();
                $table->string('client_name')->nullable();
                $table->unsignedBigInteger('agency_id')->nullable()->index();
                $table->string('agency_name')->nullable();
                $table->unsignedBigInteger('executive_id')->nullable()->index();
                $table->unsignedBigInteger('created_by')->nullable()->index();
                $table->unsignedBigInteger('plan_proposal_id')->nullable()->index();
                $table->string('billing_type', 20)->default('direct');
                $table->string('period_label', 120)->nullable();
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->string('payment_terms', 120)->nullable();
                $table->longText('plan_description')->nullable();
                $table->text('notes')->nullable();
                $table->string('allocation_mode', 20)->default('proportional');
                $table->decimal('table_gross_total', 14, 2)->default(0);
                $table->decimal('gross_total', 14, 2)->default(0);
                $table->decimal('discount_percent', 8, 4)->default(0);
                $table->decimal('discount_value', 14, 2)->default(0);
                $table->decimal('agency_commission_percent', 8, 4)->default(0);
                $table->decimal('agency_commission_value', 14, 2)->default(0);
                $table->boolean('deduct_agency_commission')->default(false);
                $table->decimal('extra_deduction_value', 14, 2)->default(0);
                $table->string('extra_deduction_label', 120)->nullable();
                $table->decimal('net_total', 14, 2)->default(0);
                $table->string('status', 20)->default('draft');
                $table->timestamp('approved_at')->nullable();
                $table->timestamp('converted_at')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('plan_allocation_items')) {
            Schema::create('plan_allocation_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('plan_allocation_id')->constrained('plan_allocations')->cascadeOnDelete();
                $table->unsignedBigInteger('vehicle_id')->nullable()->index();
                $table->string('vehicle_name')->nullable();
                $table->unsignedBigInteger('price_table_id')->nullable();
                $table->unsignedBigInteger('price_table_entry_id')->nullable();
                $table->unsignedBigInteger('commercial_format_id')->nullable();
                $table->string('entry_type', 60)->nullable();
                $table->string('item_name');
                $table->string('format_label', 120)->nullable();
                $table->string('duration_label', 40)->nullable();
                $table->decimal('conversion_multiplier', 8, 4)->default(1.0000);
                $table->string('frequency_schedule', 160)->nullable();
                $table->string('delivery_summary')->nullable();
                $table->text('description')->nullable();
                $table->decimal('quantity', 10, 2)->default(1);
                $table->decimal('table_unit_price', 14, 2)->default(0);
                $table->decimal('unit_price', 14, 2)->default(0);
                $table->decimal('gross_total', 14, 2)->default(0);
                $table->decimal('share_percent', 8, 4)->default(0);
                $table->decimal('net_total', 14, 2)->default(0);
                $table->boolean('is_locked')->default(false);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_allocation_items');
        Schema::dropIfExists('plan_allocations');
    }
};
