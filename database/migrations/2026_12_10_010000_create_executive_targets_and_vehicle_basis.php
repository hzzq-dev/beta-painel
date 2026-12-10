<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            if (! Schema::hasColumn('vehicles', 'target_basis')) {
                $table->string('target_basis', 10)->default('net')->after('is_active');
            }
        });

        DB::table('vehicles')->get()->each(function ($v) {
            $group = mb_strtolower(trim((string) ($v->group_name ?: $v->media_type)));
            $basis = in_array($group, ['digital', 'portal / digital', 'internet', 'web'], true)
                ? 'gross'
                : 'net';
            DB::table('vehicles')->where('id', $v->id)->update(['target_basis' => $basis]);
        });

        Schema::create('executive_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('reference_month');
            $table->unsignedSmallInteger('reference_year');
            $table->string('group_name', 60)->nullable();
            $table->decimal('target_amount', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'reference_year', 'reference_month'], 'exec_targets_user_period_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('executive_targets');

        Schema::table('vehicles', function (Blueprint $table) {
            if (Schema::hasColumn('vehicles', 'target_basis')) {
                $table->dropColumn('target_basis');
            }
        });
    }
};
