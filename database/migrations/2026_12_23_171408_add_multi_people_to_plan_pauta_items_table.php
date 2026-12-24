<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('plan_pauta_items')) {
            return;
        }

        Schema::table('plan_pauta_items', function (Blueprint $table) {
            if (! Schema::hasColumn('plan_pauta_items', 'requesters')) {
                $table->json('requesters')->nullable()->after('requester_name');
            }
            if (! Schema::hasColumn('plan_pauta_items', 'assignees')) {
                $table->json('assignees')->nullable()->after('assignee_name');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('plan_pauta_items')) {
            return;
        }

        Schema::table('plan_pauta_items', function (Blueprint $table) {
            $cols = array_filter(['requesters', 'assignees'], fn (string $c) => Schema::hasColumn('plan_pauta_items', $c));
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
