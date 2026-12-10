<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_groups', function (Blueprint $table) {$table->id();
            $table->string('name', 60)->unique();$table->string('slug', 80)->unique();
            $table->boolean('is_active')->default(true);$table->timestamps();
        });

        $defaults = ['Jornal', 'Digital', 'Rádio', 'TV', 'Rede'];
        $existingFromVehicles = DB::table('vehicles')
            ->whereNotNull('group_name')
            ->where('group_name', '!=', '')
            ->pluck('group_name')
            ->all();
        $existingFromFormats = DB::table('commercial_formats')
            ->where('scope_type', 'grupo')
            ->whereNotNull('scope_group')
            ->where('scope_group', '!=', '')
            ->pluck('scope_group')
            ->all();

        $all = array_unique(array_filter(array_map(
            fn ($g) => trim((string)$g),
            array_merge($defaults, $existingFromVehicles,$existingFromFormats)
        )));

        $now = now();
        foreach ($all as$name) {
            $baseSlug = Str::slug($name) ?: 'grupo';
            $slug =$baseSlug;
            $i = 2;
            while (DB::table('vehicle_groups')->where('slug', $slug)->exists()) {$slug = $baseSlug . '-' .$i;
                $i++;
            }

            DB::table('vehicle_groups')->insertOrIgnore([
                'name' => $name,
                'slug' => $slug,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_groups');
    }
};
