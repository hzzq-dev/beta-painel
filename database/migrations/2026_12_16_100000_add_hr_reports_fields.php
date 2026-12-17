<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            if (! Schema::hasColumn('companies', 'code')) {
                $table->string('code', 20)->nullable()->index()->after('id');
            }
            if (! Schema::hasColumn('companies', 'unit_code')) {
                $table->string('unit_code', 30)->nullable()->after('code');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'registration_number')) {
                $table->string('registration_number', 30)->nullable()->index()->after('name');
            }
            if (! Schema::hasColumn('users', 'work_team')) {
                $table->string('work_team', 150)->nullable()->after('department');
            }
            if (! Schema::hasColumn('users', 'work_schedule_type')) {
                $table->string('work_schedule_type', 30)->nullable()->default('5X2')->after('work_team');
            }
            if (! Schema::hasColumn('users', 'work_hours')) {
                $table->string('work_hours', 120)->nullable()->after('work_schedule_type');
            }
            if (! Schema::hasColumn('users', 'daily_hours')) {
                $table->string('daily_hours', 15)->nullable()->default('08:24')->after('work_hours');
            }
            if (! Schema::hasColumn('users', 'weekly_hours')) {
                $table->string('weekly_hours', 15)->nullable()->default('42')->after('daily_hours');
            }
            if (! Schema::hasColumn('users', 'monthly_hours')) {
                $table->string('monthly_hours', 15)->nullable()->default('210')->after('weekly_hours');
            }
        });

        Schema::table('employee_leaves', function (Blueprint $table) {
            $table->date('start_date')->nullable()->change();
            $table->date('end_date')->nullable()->change();

            if (! Schema::hasColumn('employee_leaves', 'acquisition_label')) {
                $table->string('acquisition_label', 30)->nullable()->index()->after('days_count');
            }
            if (! Schema::hasColumn('employee_leaves', 'acquisition_due_date')) {
                $table->date('acquisition_due_date')->nullable()->after('acquisition_end');
            }
            if (! Schema::hasColumn('employee_leaves', 'acquisition_limit_date')) {
                $table->date('acquisition_limit_date')->nullable()->after('acquisition_due_date');
            }
            if (! Schema::hasColumn('employee_leaves', 'payment_status')) {
                $table->string('payment_status', 120)->nullable()->after('acquisition_limit_date');
            }
        });
    }

    public function down(): void
    {
        // Mantém dados preservados
    }
};
