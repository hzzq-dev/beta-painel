<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plan_products', function (Blueprint $table) {
            if (! Schema::hasColumn('plan_products', 'pptx_template_path')) {
                $table->string('pptx_template_path')->nullable()->after('pptx_bg_image_path');
            }
            if (! Schema::hasColumn('plan_products', 'region_scope')) {
                $table->string('region_scope', 120)->nullable()->after('category');
            }
            if (! Schema::hasColumn('plan_products', 'valid_from')) {
                $table->date('valid_from')->nullable()->after('region_scope');
            }
            if (! Schema::hasColumn('plan_products', 'valid_until')) {
                $table->date('valid_until')->nullable()->after('valid_from');
            }
        });

        Schema::table('plan_product_items', function (Blueprint $table) {
            if (! Schema::hasColumn('plan_product_items', 'slide_template_path')) {
                $table->string('slide_template_path')->nullable()->after('specifications');
            }
            if (! Schema::hasColumn('plan_product_items', 'delivery_summary')) {
                $table->string('delivery_summary')->nullable()->after('slide_template_path');
            }
        });

        Schema::create('price_tables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
            $table->string('title');
            $table->string('region_label', 120)->nullable();
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();
            $table->string('payment_terms')->nullable();
            $table->text('general_conditions')->nullable();
            $table->text('notes')->nullable();
            $table->string('source_pdf_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('price_table_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('price_table_id')->constrained('price_tables')->cascadeOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
            $table->foreignId('commercial_format_id')->nullable()->constrained('commercial_formats')->nullOnDelete();
            $table->string('entry_type', 40)->default('avulso'); // avulso | patrocinio_programa | patrocinio_quadro | rede_especial
            $table->string('name');
            $table->string('format_label', 120)->nullable();
            $table->string('frequency_schedule', 120)->nullable();
            $table->string('time_slot', 120)->nullable();
            $table->string('quota_label', 80)->nullable();
            $table->string('daily_delivery', 255)->nullable();
            $table->string('monthly_delivery', 255)->nullable();
            $table->decimal('base_price', 12, 2)->default(0);
            $table->string('slide_template_path')->nullable();
            $table->text('observations')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('price_table_conversions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('price_table_id')->constrained('price_tables')->cascadeOnDelete();
            $table->string('duration_label', 30);
            $table->decimal('multiplier', 8, 2)->default(1);
            $table->string('notes', 255)->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_table_conversions');
        Schema::dropIfExists('price_table_entries');
        Schema::dropIfExists('price_tables');

        Schema::table('plan_product_items', function (Blueprint $table) {
            foreach (['slide_template_path', 'delivery_summary'] as $col) {
                if (Schema::hasColumn('plan_product_items', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('plan_products', function (Blueprint $table) {
            foreach (['pptx_template_path', 'region_scope', 'valid_from', 'valid_until'] as $col) {
                if (Schema::hasColumn('plan_products', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};