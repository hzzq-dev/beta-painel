<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('clients') && Schema::hasColumn('clients', 'state')) {
            DB::statement('ALTER TABLE clients MODIFY state VARCHAR(5) NULL');
        }
        if (Schema::hasTable('agencies') && Schema::hasColumn('agencies', 'state')) {
            DB::statement('ALTER TABLE agencies MODIFY state VARCHAR(5) NULL');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('clients') && Schema::hasColumn('clients', 'state')) {
            DB::statement('ALTER TABLE clients MODIFY state VARCHAR(2) NULL');
        }
        if (Schema::hasTable('agencies') && Schema::hasColumn('agencies', 'state')) {
            DB::statement('ALTER TABLE agencies MODIFY state VARCHAR(2) NULL');
        }
    }
};
