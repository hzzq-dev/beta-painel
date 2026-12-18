<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('annual_plans')) {
            Schema::create('annual_plans', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('executive_id')->default(0); // 0 = Consolidado Equipe
                $table->unsignedSmallInteger('base_year');
                $table->unsignedSmallInteger('compare_year');
                $table->string('group_name', 60)->default('ALL');
                $table->string('title', 255)->nullable();
                $table->json('tags')->nullable();
                $table->text('executive_summary')->nullable();
                $table->text('highlights')->nullable();
                $table->text('risks_attention')->nullable();
                $table->text('action_plan')->nullable();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['executive_id', 'base_year', 'compare_year', 'group_name'], 'annual_plans_scope_unique');
            });
        }

        if (! Schema::hasTable('annual_plan_months')) {
            Schema::create('annual_plan_months', function (Blueprint $table) {
                $table->id();
                $table->foreignId('annual_plan_id')->constrained('annual_plans')->cascadeOnDelete();
                $table->unsignedTinyInteger('month'); // 1..12
                $table->decimal('base_target_override', 14, 2)->nullable();
                $table->decimal('base_billed_override', 14, 2)->nullable();
                $table->decimal('compare_target_override', 14, 2)->nullable();
                $table->decimal('compare_billed_override', 14, 2)->nullable();
                $table->json('tags')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique(['annual_plan_id', 'month'], 'annual_plan_months_unique');
            });
        }

        if (! Schema::hasTable('annual_plan_client_notes')) {
            Schema::create('annual_plan_client_notes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('annual_plan_id')->constrained('annual_plans')->cascadeOnDelete();
                $table->unsignedBigInteger('client_id')->nullable();
                $table->string('client_name', 255);
                $table->decimal('base_billed_override', 14, 2)->nullable();
                $table->decimal('compare_billed_override', 14, 2)->nullable();
                $table->decimal('next_year_goal', 14, 2)->nullable();
                $table->json('tags')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['annual_plan_id', 'client_id'], 'annual_plan_client_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('annual_plan_client_notes');
        Schema::dropIfExists('annual_plan_months');
        Schema::dropIfExists('annual_plans');
    }
};
