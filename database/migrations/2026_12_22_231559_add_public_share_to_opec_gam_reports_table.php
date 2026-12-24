<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('opec_gam_reports')) {
            return;
        }

        Schema::table('opec_gam_reports', function (Blueprint $table) {
            if (! Schema::hasColumn('opec_gam_reports', 'share_token')) {
                $table->string('share_token', 64)->nullable()->unique()->after('status');
            }
            if (! Schema::hasColumn('opec_gam_reports', 'share_enabled')) {
                $table->boolean('share_enabled')->default(false)->after('share_token');
            }
            if (! Schema::hasColumn('opec_gam_reports', 'share_views')) {
                $table->unsignedInteger('share_views')->default(0)->after('share_enabled');
            }
            if (! Schema::hasColumn('opec_gam_reports', 'share_last_viewed_at')) {
                $table->timestamp('share_last_viewed_at')->nullable()->after('share_views');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('opec_gam_reports')) {
            return;
        }

        Schema::table('opec_gam_reports', function (Blueprint $table) {
            $cols = array_filter(
                ['share_token', 'share_enabled', 'share_views', 'share_last_viewed_at'],
                fn (string $c) => Schema::hasColumn('opec_gam_reports', $c)
            );
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
