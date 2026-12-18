<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('opec_editais')) {
            Schema::create('opec_editais', function (Blueprint $table) {
                $table->id();
                $table->string('title', 255);
                $table->string('client_name', 255)->nullable();
                $table->string('run_dates', 120)->nullable();
                $table->string('status', 30)->default('rascunho');
                $table->string('source_type', 20)->default('generator');
                $table->unsignedTinyInteger('cols')->default(2);
                $table->decimal('height_cm', 6, 2)->default(10.00);
                $table->unsignedSmallInteger('dpi')->default(300);
                $table->json('config')->nullable();
                $table->string('artwork_path', 255)->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('opec_calhaus')) {
            Schema::create('opec_calhaus', function (Blueprint $table) {
                $table->id();
                $table->string('name', 255);
                $table->string('file_path', 255);
                $table->unsignedTinyInteger('cols')->default(2);
                $table->decimal('height_cm', 6, 2)->nullable();
                $table->unsignedInteger('width_px')->default(0);
                $table->unsignedInteger('height_px')->default(0);
                $table->decimal('aspect_ratio', 8, 4)->default(1.0000);
                $table->boolean('is_active')->default(true);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('opec_calhaus');
        Schema::dropIfExists('opec_editais');
    }
};
