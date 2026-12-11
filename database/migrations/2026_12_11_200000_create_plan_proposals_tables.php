<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('plan_proposals')) {
            Schema::create('plan_proposals', function (Blueprint $table) {
                $table->id();
                $table->string('proposal_number', 40)->unique();
                $table->unsignedInteger('sequential_number')->default(1);
                $table->unsignedSmallInteger('reference_year');
                $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
                $table->string('client_name', 255)->nullable();
                $table->foreignId('agency_id')->nullable()->constrained('agencies')->nullOnDelete();
                $table->string('agency_name', 255)->nullable();
                $table->foreignId('executive_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('title', 255);
                $table->string('campaign_name', 255)->nullable();
                $table->string('period_label', 120)->nullable();
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->date('valid_until')->nullable();
                $table->string('billing_type', 20)->default('direct');
                $table->decimal('discount_percent', 6, 2)->default(0);
                $table->string('payment_terms', 120)->default('10 DFQ');
                $table->text('objective_briefing')->nullable();
                $table->text('general_observations')->nullable();
                $table->decimal('gross_total', 14, 2)->default(0);
                $table->decimal('modifiers_total', 14, 2)->default(0);
                $table->decimal('net_total', 14, 2)->default(0);
                $table->string('status', 30)->default('draft');
                $table->timestamp('approved_at')->nullable();
                $table->timestamp('converted_at')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['reference_year', 'status']);
                $table->index('created_by');
            });
        }

        if (! Schema::hasTable('plan_proposal_products')) {
            Schema::create('plan_proposal_products', function (Blueprint $table) {
                $table->id();
                $table->foreignId('plan_proposal_id')->constrained('plan_proposals')->cascadeOnDelete();
                $table->foreignId('plan_product_id')->nullable()->constrained('plan_products')->nullOnDelete();
                $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
                $table->string('name', 255);
                $table->string('category', 50)->default('patrocinio');
                $table->string('determination', 255)->nullable();
                $table->string('frequency_schedule', 255)->nullable();
                $table->text('hosts_cast')->nullable();
                $table->text('editorial_synopsis')->nullable();
                $table->string('selected_quota', 120)->nullable();
                $table->string('pricing_mode', 40)->default('monthly');
                $table->decimal('quantity_multiplier', 8, 2)->default(1);
                $table->decimal('base_price', 14, 2)->default(0);
                $table->decimal('negotiated_price', 14, 2)->default(0);
                $table->decimal('net_talent_fee', 12, 2)->nullable();
                $table->boolean('is_partial')->default(false);
                $table->boolean('include_vehicle_institutional')->default(true);
                $table->text('observations')->nullable();
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('plan_proposal_items')) {
            Schema::create('plan_proposal_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('plan_proposal_product_id')->constrained('plan_proposal_products')->cascadeOnDelete();
                $table->foreignId('plan_product_item_id')->nullable()->constrained('plan_product_items')->nullOnDelete();
                $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
                $table->foreignId('commercial_format_id')->nullable()->constrained('commercial_formats')->nullOnDelete();
                $table->string('channel', 40)->default('radio');
                $table->string('title', 255);
                $table->string('specifications', 255)->nullable();
                $table->decimal('quantity', 10, 2)->default(1);
                $table->string('unit_label', 60)->default('inserções');
                $table->decimal('unit_value', 12, 2)->default(0);
                $table->boolean('is_selected')->default(true);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('plan_proposal_modifiers')) {
            Schema::create('plan_proposal_modifiers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('plan_proposal_product_id')->constrained('plan_proposal_products')->cascadeOnDelete();
                $table->foreignId('plan_product_modifier_id')->nullable()->constrained('plan_product_modifiers')->nullOnDelete();
                $table->string('label', 255);
                $table->string('modifier_type', 30)->default('percent_add');
                $table->decimal('value', 12, 2)->default(0);
                $table->boolean('is_applied')->default(false);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        Schema::table('insertion_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('insertion_orders', 'plan_proposal_id')) {
                $table->foreignId('plan_proposal_id')
                    ->nullable()
                    ->after('invoicing_type_id')
                    ->constrained('plan_proposals')
                    ->nullOnDelete();
                $table->index('plan_proposal_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('insertion_orders', function (Blueprint $table) {
            if (Schema::hasColumn('insertion_orders', 'plan_proposal_id')) {
                $table->dropConstrainedForeignId('plan_proposal_id');
            }
        });

        Schema::dropIfExists('plan_proposal_modifiers');
        Schema::dropIfExists('plan_proposal_items');
        Schema::dropIfExists('plan_proposal_products');
        Schema::dropIfExists('plan_proposals');
    }
};