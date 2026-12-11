<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Permissoes modulares em users
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'can_access_commercial')) {
                $table->boolean('can_access_commercial')->default(true)->after('require_team_goal');
            }
            if (! Schema::hasColumn('users', 'can_access_planning')) {
                $table->boolean('can_access_planning')->default(false)->after('can_access_commercial');
            }
            if (! Schema::hasColumn('users', 'can_access_crm')) {
                $table->boolean('can_access_crm')->default(true)->after('can_access_planning');
            }
            if (! Schema::hasColumn('users', 'can_access_finance')) {
                $table->boolean('can_access_finance')->default(true)->after('can_access_crm');
            }
        });

        // Garante que Super Admins atuais tenham acesso irrestrito
        DB::table('users')
            ->whereIn('role', ['admin', 'super_admin'])
            ->update([
                'can_access_commercial' => true,
                'can_access_planning' => true,
                'can_access_crm' => true,
                'can_access_finance' => true,
            ]);

        // 2. Identidade Visual (.pptx) & Midia Kit Institucional em vehicles
        Schema::table('vehicles', function (Blueprint $table) {
            if (! Schema::hasColumn('vehicles', 'website_url')) {
                $table->string('website_url', 255)->nullable()->after('email');
            }
            if (! Schema::hasColumn('vehicles', 'pptx_bg_color')) {
                $table->string('pptx_bg_color', 20)->default('#F3F4F6')->after('website_url');
            }
            if (! Schema::hasColumn('vehicles', 'pptx_accent_color')) {
                $table->string('pptx_accent_color', 20)->default('#D97706')->after('pptx_bg_color');
            }
            if (! Schema::hasColumn('vehicles', 'pptx_text_color')) {
                $table->string('pptx_text_color', 20)->default('#1F2937')->after('pptx_accent_color');
            }
            if (! Schema::hasColumn('vehicles', 'pptx_dark_theme')) {
                $table->boolean('pptx_dark_theme')->default(false)->after('pptx_text_color');
            }
            if (! Schema::hasColumn('vehicles', 'pptx_bg_image_path')) {
                $table->string('pptx_bg_image_path', 255)->nullable()->after('pptx_dark_theme');
            }
            if (! Schema::hasColumn('vehicles', 'pptx_cover_image_path')) {
                $table->string('pptx_cover_image_path', 255)->nullable()->after('pptx_bg_image_path');
            }
            if (! Schema::hasColumn('vehicles', 'institutional_headline')) {
                $table->string('institutional_headline', 255)->nullable()->after('pptx_cover_image_path');
            }
            if (! Schema::hasColumn('vehicles', 'institutional_text')) {
                $table->text('institutional_text')->nullable()->after('institutional_headline');
            }
            if (! Schema::hasColumn('vehicles', 'audience_summary')) {
                $table->text('audience_summary')->nullable()->after('institutional_text');
            }
            if (! Schema::hasColumn('vehicles', 'audience_source')) {
                $table->string('audience_source', 255)->nullable()->after('audience_summary');
            }
            if (! Schema::hasColumn('vehicles', 'social_metrics')) {
                $table->text('social_metrics')->nullable()->after('audience_source');
            }
            if (! Schema::hasColumn('vehicles', 'coverage_summary')) {
                $table->text('coverage_summary')->nullable()->after('social_metrics');
            }
        });

        // 3. Catalogo de Produtos / Projetos do Planejamento
        if (! Schema::hasTable('plan_products')) {
            Schema::create('plan_products', function (Blueprint $table) {
                $table->id();
                $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
                $table->string('name', 255);
                $table->string('slug', 255)->unique();
                $table->string('category', 50)->default('patrocinio');
                $table->string('determination', 255)->nullable();
                $table->string('frequency_schedule', 255)->nullable();
                $table->text('hosts_cast')->nullable();
                $table->string('youtube_live_info', 255)->nullable();
                $table->text('editorial_synopsis')->nullable();
                $table->string('pricing_mode', 40)->default('monthly');
                $table->decimal('base_table_price', 12, 2)->default(0);
                $table->decimal('net_talent_fee', 12, 2)->nullable();
                $table->unsignedInteger('quotas_available')->nullable();
                $table->text('quota_notes')->nullable();
                $table->boolean('allow_partial_selection')->default(true);
                $table->text('default_observations')->nullable();
                $table->json('reference_images')->nullable();
                $table->string('pptx_bg_image_path', 255)->nullable();
                $table->boolean('pptx_dark_theme')->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->softDeletes();

                $table->index(['vehicle_id', 'is_active']);
                $table->index('category');
            });
        }

        // 4. Itens / Entregas do Aproveitamento Comercial
        if (! Schema::hasTable('plan_product_items')) {
            Schema::create('plan_product_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('plan_product_id')->constrained('plan_products')->cascadeOnDelete();
                $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
                $table->foreignId('commercial_format_id')->nullable()->constrained('commercial_formats')->nullOnDelete();
                $table->string('channel', 40)->default('radio');
                $table->string('title', 255);
                $table->string('specifications', 255)->nullable();
                $table->decimal('quantity', 10, 2)->default(1);
                $table->string('unit_label', 60)->default('inserções');
                $table->decimal('unit_value', 12, 2)->default(0);
                $table->boolean('is_optional')->default(false);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        // 5. Modificadores de Valor (Adicionais e Descontos do Produto)
        if (! Schema::hasTable('plan_product_modifiers')) {
            Schema::create('plan_product_modifiers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('plan_product_id')->constrained('plan_products')->cascadeOnDelete();
                $table->string('label', 255);
                $table->string('modifier_type', 30)->default('percent_add');
                $table->decimal('value', 12, 2)->default(0);
                $table->string('notes', 255)->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_product_modifiers');
        Schema::dropIfExists('plan_product_items');
        Schema::dropIfExists('plan_products');

        Schema::table('vehicles', function (Blueprint $table) {
            foreach ([
                'website_url', 'pptx_bg_color', 'pptx_accent_color', 'pptx_text_color',
                'pptx_dark_theme', 'pptx_bg_image_path', 'pptx_cover_image_path',
                'institutional_headline', 'institutional_text', 'audience_summary',
                'audience_source', 'social_metrics', 'coverage_summary',
            ] as $col) {
                if (Schema::hasColumn('vehicles', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('users', function (Blueprint $table) {
            foreach ([
                'can_access_commercial', 'can_access_planning', 'can_access_crm', 'can_access_finance',
            ] as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};