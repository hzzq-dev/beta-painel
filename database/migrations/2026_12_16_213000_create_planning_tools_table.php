<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('planning_tools')) {
            Schema::create('planning_tools', function (Blueprint $table) {
                $table->id();
                $table->string('title', 120);
                $table->string('slug', 80)->unique();
                $table->string('subtitle', 255)->nullable();
                $table->string('badge_text', 40)->nullable();
                $table->string('tool_type', 30)->default('links_grid');
                $table->string('external_url', 1000)->nullable();
                $table->boolean('open_in_new_tab')->default(true);
                $table->unsignedSmallInteger('iframe_height')->default(760);
                $table->string('file_path', 500)->nullable();
                $table->longText('body')->nullable();
                $table->json('cards')->nullable();
                $table->json('allowed_roles')->nullable();
                $table->unsignedInteger('sort_order')->default(10);
                $table->boolean('is_default')->default(false);
                $table->boolean('is_active')->default(true);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('module_settings')) {
            $now = now();
            $initial = [
                'portal_planning_proposal_generator' => false,
                'portal_planning_studio' => true,
            ];

            foreach ($initial as $key => $enabled) {
                if (! DB::table('module_settings')->where('key', $key)->exists()) {
                    DB::table('module_settings')->insert([
                        'key' => $key,
                        'is_enabled' => $enabled,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('planning_tools');
    }
};
