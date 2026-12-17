<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('companies')) {
            Schema::create('companies', function (Blueprint $table) {
                $table->id();
                $table->string('legal_name', 255);
                $table->string('trade_name', 255)->nullable();
                $table->string('cnpj', 30)->nullable()->index();
                $table->string('segment', 40)->default('radio');
                $table->string('city', 120)->nullable();
                $table->string('state', 2)->nullable()->default('RS');
                $table->text('notes')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        Schema::table('users', function (Blueprint $table) {
            // Permite cadastrar colaboradores sem e-mail corporativo (sem acesso ao sistema)
            $table->string('email')->nullable()->change();

            if (! Schema::hasColumn('users', 'can_access_hr')) {
                $table->boolean('can_access_hr')->default(false)->after('can_access_finance');
            }
            if (! Schema::hasColumn('users', 'company_id')) {
                $table->foreignId('company_id')->nullable()->after('manager_id')->constrained('companies')->nullOnDelete();
            }
            if (! Schema::hasColumn('users', 'vehicle_id')) {
                $table->foreignId('vehicle_id')->nullable()->after('company_id')->constrained('vehicles')->nullOnDelete();
            }
            if (! Schema::hasColumn('users', 'avatar_path')) {
                $table->string('avatar_path', 255)->nullable()->after('name');
            }
            if (! Schema::hasColumn('users', 'cpf')) {
                $table->string('cpf', 20)->nullable()->index()->after('email');
            }
            if (! Schema::hasColumn('users', 'rg')) {
                $table->string('rg', 30)->nullable()->after('cpf');
            }
            if (! Schema::hasColumn('users', 'birth_date')) {
                $table->date('birth_date')->nullable()->after('rg');
            }
            if (! Schema::hasColumn('users', 'phone')) {
                $table->string('phone', 30)->nullable()->after('birth_date');
            }
            if (! Schema::hasColumn('users', 'personal_email')) {
                $table->string('personal_email', 255)->nullable()->after('phone');
            }
            if (! Schema::hasColumn('users', 'address')) {
                $table->string('address', 255)->nullable()->after('personal_email');
            }
            if (! Schema::hasColumn('users', 'city')) {
                $table->string('city', 120)->nullable()->after('address');
            }
            if (! Schema::hasColumn('users', 'state')) {
                $table->string('state', 2)->nullable()->after('city');
            }
            if (! Schema::hasColumn('users', 'emergency_contact_name')) {
                $table->string('emergency_contact_name', 150)->nullable()->after('state');
            }
            if (! Schema::hasColumn('users', 'emergency_contact_phone')) {
                $table->string('emergency_contact_phone', 30)->nullable()->after('emergency_contact_name');
            }
            if (! Schema::hasColumn('users', 'job_title')) {
                $table->string('job_title', 150)->nullable()->after('vehicle_id');
            }
            if (! Schema::hasColumn('users', 'department')) {
                $table->string('department', 120)->nullable()->after('job_title');
            }
            if (! Schema::hasColumn('users', 'contract_type')) {
                $table->string('contract_type', 30)->nullable()->after('department');
            }
            if (! Schema::hasColumn('users', 'admission_date')) {
                $table->date('admission_date')->nullable()->after('contract_type');
            }
            if (! Schema::hasColumn('users', 'termination_date')) {
                $table->date('termination_date')->nullable()->after('admission_date');
            }
            if (! Schema::hasColumn('users', 'employment_status')) {
                $table->string('employment_status', 30)->default('active')->after('termination_date');
            }
            if (! Schema::hasColumn('users', 'hr_notes')) {
                $table->text('hr_notes')->nullable()->after('employment_status');
            }
        });

        if (! Schema::hasTable('user_documents')) {
            Schema::create('user_documents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('category', 50)->default('outros');
                $table->string('title', 255);
                $table->string('file_path', 255);
                $table->date('issue_date')->nullable();
                $table->date('expires_at')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('employee_leaves')) {
            Schema::create('employee_leaves', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
                $table->string('leave_type', 40)->default('ferias');
                $table->string('status', 30)->default('approved');
                $table->date('start_date');
                $table->date('end_date');
                $table->unsignedSmallInteger('days_count')->default(1);
                $table->date('acquisition_start')->nullable();
                $table->date('acquisition_end')->nullable();
                $table->unsignedTinyInteger('sell_days')->default(0);
                $table->string('attachment_path', 255)->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_leaves');
        Schema::dropIfExists('user_documents');
        Schema::dropIfExists('companies');
    }
};
