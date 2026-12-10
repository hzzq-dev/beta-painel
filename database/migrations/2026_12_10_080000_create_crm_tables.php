<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_contact_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('crm_segments', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('crm_situations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->string('color', 30)->default('gray');
            $table->boolean('requires_followup')->default(false);
            $table->boolean('is_closed_deal')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('crm_justifications', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('crm_worklogs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('work_date');
            $table->time('started_at')->nullable();
            $table->time('lunch_start_at')->nullable();
            $table->time('lunch_end_at')->nullable();
            $table->time('ended_at')->nullable();
            $table->foreignId('crm_justification_id')->nullable()->constrained('crm_justifications')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'work_date']);
        });

        Schema::create('crm_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->foreignId('insertion_order_id')->nullable()->constrained('insertion_orders')->nullOnDelete();
            $table->date('activity_date');
            $table->time('activity_time')->nullable();
            $table->foreignId('crm_contact_type_id')->nullable()->constrained('crm_contact_types')->nullOnDelete();
            $table->string('advertiser_name');
            $table->string('address')->nullable();
            $table->string('address_number', 30)->nullable();
            $table->string('address_complement', 120)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('mobile', 40)->nullable();
            $table->string('contact_name', 150)->nullable();
            $table->string('email', 180)->nullable();
            $table->foreignId('crm_segment_id')->nullable()->constrained('crm_segments')->nullOnDelete();
            $table->boolean('client_on_air')->default(false);
            $table->text('development');
            $table->foreignId('crm_situation_id')->nullable()->constrained('crm_situations')->nullOnDelete();
            $table->unsignedSmallInteger('followup_days')->nullable();
            $table->date('followup_date')->nullable();
            $table->timestamp('followup_completed_at')->nullable();
            $table->json('deal_vehicle_ids')->nullable();
            $table->decimal('deal_value', 14, 2)->nullable();
            $table->date('deal_start_date')->nullable();
            $table->string('deal_end_type', 20)->nullable();
            $table->date('deal_end_date')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'activity_date']);
            $table->index(['user_id', 'followup_date', 'followup_completed_at'], 'crm_act_followup_idx');
            $table->index('crm_situation_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_activities');
        Schema::dropIfExists('crm_worklogs');
        Schema::dropIfExists('crm_justifications');
        Schema::dropIfExists('crm_situations');
        Schema::dropIfExists('crm_segments');
        Schema::dropIfExists('crm_contact_types');
    }
};