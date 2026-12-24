<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('gam_settings')) {
            Schema::create('gam_settings', function (Blueprint $table) {
                $table->id();
                $table->boolean('is_active')->default(false);
                $table->string('network_code', 60)->nullable();
                $table->string('network_name', 191)->nullable();
                $table->string('service_account_email', 191)->nullable();
                $table->longText('service_account_json')->nullable();
                $table->string('default_timezone', 64)->default('America/Sao_Paulo');
                $table->timestamp('last_tested_at')->nullable();
                $table->string('last_test_status', 32)->nullable();
                $table->text('last_test_message')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('opec_gam_reports')) {
            Schema::create('opec_gam_reports', function (Blueprint $table) {
                $table->id();
                $table->string('title', 255);
                $table->foreignId('insertion_order_id')->nullable()->constrained('insertion_orders')->nullOnDelete();
                $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
                $table->string('pi_number', 120)->nullable();
                $table->string('client_name', 255)->nullable();
                $table->string('agency_name', 255)->nullable();
                $table->string('campaign_name', 255)->nullable();
                $table->string('gam_order_id', 80)->nullable()->index();
                $table->string('gam_order_name', 255)->nullable();
                $table->string('gam_advertiser_name', 255)->nullable();
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->unsignedBigInteger('contracted_impressions')->default(0);
                $table->unsignedBigInteger('delivered_impressions')->default(0);
                $table->unsignedBigInteger('total_clicks')->default(0);
                $table->decimal('ctr', 8, 4)->default(0);
                $table->unsignedBigInteger('viewable_impressions')->default(0);
                $table->unsignedBigInteger('measurable_impressions')->default(0);
                $table->decimal('viewability_rate', 8, 4)->default(0);
                $table->decimal('delivery_percent', 8, 2)->default(0);
                $table->string('source', 32)->default('api');
                $table->string('status', 32)->default('draft');
                $table->json('daily_breakdown')->nullable();
                $table->json('creative_breakdown')->nullable();
                $table->json('ad_unit_breakdown')->nullable();
                $table->json('device_breakdown')->nullable();
                $table->json('screenshots')->nullable();
                $table->json('raw_meta')->nullable();
                $table->text('notes')->nullable();
                $table->text('sent_to_emails')->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('opec_gam_reports');
        Schema::dropIfExists('gam_settings');
    }
};
