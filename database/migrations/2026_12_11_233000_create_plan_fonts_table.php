<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('plan_fonts')) {
            Schema::create('plan_fonts', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120);
                $table->string('family_name', 120);
                $table->string('usage_role', 30)->default('extra'); // heading | condensed | body | extra
                $table->string('file_path')->nullable();
                $table->string('font_weight', 20)->default('normal');
                $table->string('font_style', 20)->default('normal');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_fonts');
    }
};