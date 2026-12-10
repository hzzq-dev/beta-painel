<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('insertion_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('insertion_orders', 'origin')) {
                $table->string('origin', 20)->default('internal')->after('pi_number');
            }
            if (! Schema::hasColumn('insertion_orders', 'external_document_path')) {
                $table->string('external_document_path')->nullable()->after('notes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('insertion_orders', function (Blueprint $table) {$cols = [];
            if (Schema::hasColumn('insertion_orders', 'origin')) {
                $cols[] = 'origin';
            }
            if (Schema::hasColumn('insertion_orders', 'external_document_path')) {
                $cols[] = 'external_document_path';
            }
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
