<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pricing_plans')) {
            Schema::create('pricing_plans', function (Blueprint $table) {
                $table->id();
                $table->string('title', 255);
                $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
                $table->string('client_name', 255)->nullable();
                $table->foreignId('agency_id')->nullable()->constrained('agencies')->nullOnDelete();
                $table->string('agency_name', 255)->nullable();
                $table->foreignId('executive_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('billing_mode', 20)->default('direct');
                $table->string('period_label', 120)->nullable();
                $table->date('valid_until')->nullable();
                $table->string('payment_terms', 150)->nullable();
                $table->decimal('global_discount_percent', 6, 2)->default(0);
                $table->decimal('agency_commission_percent', 6, 2)->default(0);
                $table->boolean('round_totals')->default(false);
                $table->text('notes')->nullable();
                $table->json('items')->nullable();
                $table->decimal('subtotal_table', 14, 2)->default(0);
                $table->decimal('subtotal_after_item_discount', 14, 2)->default(0);
                $table->decimal('total_gross', 14, 2)->default(0);
                $table->decimal('total_commission', 14, 2)->default(0);
                $table->decimal('total_net', 14, 2)->default(0);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('module_settings') && ! DB::table('module_settings')->where('key', 'portal_planning_pricing')->exists()) {
            DB::table('module_settings')->insert([
                'key' => 'portal_planning_pricing',
                'is_enabled' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_plans');
    }
};
