<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('plan_pauta_categories')) {
            Schema::create('plan_pauta_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120);
                $table->string('slug', 140)->unique();
                $table->string('color', 20)->default('#2563eb');
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('plan_pauta_statuses')) {
            Schema::create('plan_pauta_statuses', function (Blueprint $table) {
                $table->id();
                $table->string('name', 80);
                $table->string('slug', 100)->unique();
                $table->string('color', 20)->default('#eab308');
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_done')->default(false);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('plan_pauta_items')) {
            Schema::create('plan_pauta_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
                $table->string('client_name', 255);
                $table->foreignId('category_id')->nullable()->constrained('plan_pauta_categories')->nullOnDelete();
                $table->string('category_label', 120)->nullable();
                $table->foreignId('status_id')->nullable()->constrained('plan_pauta_statuses')->nullOnDelete();
                $table->date('requested_date')->nullable()->index();
                $table->date('due_date')->nullable()->index();
                $table->string('due_time', 10)->nullable();
                $table->json('vehicle_ids')->nullable();
                $table->string('vehicle_text', 255)->nullable();
                $table->foreignId('requester_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('requester_name', 180)->nullable();
                $table->text('details')->nullable();
                $table->foreignId('assignee_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('assignee_name', 180)->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('plan_pauta_shares')) {
            Schema::create('plan_pauta_shares', function (Blueprint $table) {
                $table->id();
                $table->string('token', 64)->unique();
                $table->boolean('is_enabled')->default(false);
                $table->string('title', 180)->default('Pauta Planejamento');
                $table->unsignedInteger('views')->default(0);
                $table->timestamp('last_viewed_at')->nullable();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_pauta_items');
        Schema::dropIfExists('plan_pauta_shares');
        Schema::dropIfExists('plan_pauta_statuses');
        Schema::dropIfExists('plan_pauta_categories');
    }
};
