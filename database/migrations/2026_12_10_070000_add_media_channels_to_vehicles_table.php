<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('vehicles', 'media_channels')) {
            Schema::table('vehicles', function (Blueprint $table) {
                $table->json('media_channels')->nullable()->after('media_type');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('vehicles', 'media_channels')) {
            Schema::table('vehicles', function (Blueprint $table) {
                $table->dropColumn('media_channels');
            });
        }
    }
};
