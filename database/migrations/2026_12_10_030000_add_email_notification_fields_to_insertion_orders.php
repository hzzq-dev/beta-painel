<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('insertion_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('insertion_orders', 'publication_link')) {
                $table->string('publication_link', 500)->nullable()->after('external_document_path');
            }
            if (! Schema::hasColumn('insertion_orders', 'external_products')) {
                $table->text('external_products')->nullable()->after('publication_link');
            }
            if (! Schema::hasColumn('insertion_orders', 'notification_sent_at')) {
                $table->timestamp('notification_sent_at')->nullable()->after('external_products');
            }
        });
    }

    public function down(): void
    {
        Schema::table('insertion_orders', function (Blueprint $table) {
            $cols = [];
            foreach (['publication_link', 'external_products', 'notification_sent_at'] as $col) {
                if (Schema::hasColumn('insertion_orders', $col)) {
                    $cols[] = $col;
                }
            }
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
