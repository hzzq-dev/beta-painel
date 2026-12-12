<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plan_proposals', function (Blueprint $table) {
            if (! Schema::hasColumn('plan_proposals', 'planning_review_status')) {
                $table->string('planning_review_status', 30)->default('direct')->after('status');
                $table->index('planning_review_status');
            }
            if (! Schema::hasColumn('plan_proposals', 'sent_to_planning_at')) {
                $table->timestamp('sent_to_planning_at')->nullable()->after('planning_review_status');
            }
            if (! Schema::hasColumn('plan_proposals', 'reviewed_by')) {
                $table->foreignId('reviewed_by')->nullable()->after('sent_to_planning_at')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('plan_proposals', 'reviewed_at')) {
                $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');
            }
            if (! Schema::hasColumn('plan_proposals', 'executive_request_notes')) {
                $table->text('executive_request_notes')->nullable()->after('reviewed_at');
            }
            if (! Schema::hasColumn('plan_proposals', 'planning_feedback_notes')) {
                $table->text('planning_feedback_notes')->nullable()->after('executive_request_notes');
            }
            if (! Schema::hasColumn('plan_proposals', 'client_logo_path')) {
                $table->string('client_logo_path')->nullable()->after('client_name');
            }
            if (! Schema::hasColumn('plan_proposals', 'cover_title')) {
                $table->string('cover_title', 255)->nullable()->after('title');
            }
            if (! Schema::hasColumn('plan_proposals', 'cover_subtitle')) {
                $table->string('cover_subtitle', 255)->nullable()->after('cover_title');
            }
            if (! Schema::hasColumn('plan_proposals', 'show_prices_on_product_slides')) {
                $table->boolean('show_prices_on_product_slides')->default(false)->after('discount_percent');
            }
            if (! Schema::hasColumn('plan_proposals', 'custom_slides')) {
                $table->json('custom_slides')->nullable()->after('general_observations');
            }
            if (! Schema::hasColumn('plan_proposals', 'revised_pptx_path')) {
                $table->string('revised_pptx_path')->nullable()->after('planning_feedback_notes');
            }
            if (! Schema::hasColumn('plan_proposals', 'revised_pptx_original_name')) {
                $table->string('revised_pptx_original_name')->nullable()->after('revised_pptx_path');
            }
            if (! Schema::hasColumn('plan_proposals', 'revised_pptx_uploaded_at')) {
                $table->timestamp('revised_pptx_uploaded_at')->nullable()->after('revised_pptx_original_name');
            }
            if (! Schema::hasColumn('plan_proposals', 'pptx_downloaded_count')) {
                $table->unsignedInteger('pptx_downloaded_count')->default(0)->after('revised_pptx_uploaded_at');
            }
            if (! Schema::hasColumn('plan_proposals', 'last_pptx_downloaded_at')) {
                $table->timestamp('last_pptx_downloaded_at')->nullable()->after('pptx_downloaded_count');
            }
        });

        Schema::table('clients', function (Blueprint $table) {
            if (! Schema::hasColumn('clients', 'logo_path')) {
                $table->string('logo_path')->nullable()->after('trade_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('plan_proposals', function (Blueprint $table) {
            if (Schema::hasColumn('plan_proposals', 'reviewed_by')) {
                $table->dropConstrainedForeignId('reviewed_by');
            }
            foreach ([
                'planning_review_status',
                'sent_to_planning_at',
                'reviewed_at',
                'executive_request_notes',
                'planning_feedback_notes',
                'client_logo_path',
                'cover_title',
                'cover_subtitle',
                'show_prices_on_product_slides',
                'custom_slides',
                'revised_pptx_path',
                'revised_pptx_original_name',
                'revised_pptx_uploaded_at',
                'pptx_downloaded_count',
                'last_pptx_downloaded_at',
            ] as $col) {
                if (Schema::hasColumn('plan_proposals', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('clients', function (Blueprint $table) {
            if (Schema::hasColumn('clients', 'logo_path')) {
                $table->dropColumn('logo_path');
            }
        });
    }
};