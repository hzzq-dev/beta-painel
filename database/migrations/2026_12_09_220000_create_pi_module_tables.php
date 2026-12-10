<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('media_type', 30)->default('jornal'); // tv, radio, jornal, digital, grupo
            $table->string('company_name')->nullable();
            $table->string('cnpj', 20)->nullable();
            $table->string('logo_path')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('address')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('commercial_formats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->string('code', 40)->nullable();
            $table->string('name');
            $table->string('unit_type', 30)->default('insercao'); // insercao, pagina, coluna_cm, diaria, cpm, pacote
            $table->string('dimensions_or_duration', 80)->nullable(); // ex: 30s, 6 col x 52 cm, 970x250
            $table->decimal('table_price', 12, 2)->default(0);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('person_type', 2)->default('PJ'); // PJ ou PF
            $table->string('document', 20)->unique(); // CNPJ ou CPF
            $table->string('name'); // Razão Social ou Nome Completo
            $table->string('trade_name')->nullable(); // Nome Fantasia
            $table->string('state_registration', 30)->nullable();
            $table->string('municipal_registration', 30)->nullable();
            $table->string('contact_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('zip_code', 15)->nullable();
            $table->string('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('state', 2)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('agencies', function (Blueprint $table) {
            $table->id();
            $table->string('cnpj', 20)->unique();
            $table->string('name'); // Razão Social
            $table->string('trade_name')->nullable(); // Nome Fantasia
            $table->string('state_registration', 30)->nullable();
            $table->decimal('default_commission_percent', 5, 2)->default(20.00);
            $table->string('contact_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('zip_code', 15)->nullable();
            $table->string('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('state', 2)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('insertion_orders', function (Blueprint $table) {
            $table->id();
            $table->string('pi_number', 30)->unique();
            $table->string('billing_type', 10)->default('direct'); // direct | agency
            $table->foreignId('vehicle_id')->constrained()->restrictOnDelete();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('agency_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('executive_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('campaign_name');
            $table->unsignedTinyInteger('reference_month');
            $table->unsignedSmallInteger('reference_year');
            $table->date('issue_date');
            $table->date('due_date')->nullable();
            $table->string('payment_terms', 120)->nullable();
            $table->decimal('gross_total', 12, 2)->default(0);
            $table->decimal('discount_percent', 5, 2)->default(0);
            $table->decimal('agency_commission_percent', 5, 2)->default(0);
            $table->decimal('agency_commission_value', 12, 2)->default(0);
            $table->decimal('net_total', 12, 2)->default(0);
            $table->string('status', 20)->default('draft'); // draft, pending, approved, invoiced, cancelled
            $table->text('material_notes')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('insertion_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('insertion_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('commercial_format_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description'); // Programa, caderno, posição ou título da peça
            $table->string('format_label', 120)->nullable(); // Snapshot do formato/duração
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->decimal('discount_percent', 5, 2)->default(0);
            $table->json('days')->nullable(); // Mapa {"1": 1, "5": 2, ...} para dias 1..31
            $table->unsignedInteger('total_insertions')->default(0);
            $table->decimal('total_price', 12, 2)->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('insertion_order_items');
        Schema::dropIfExists('insertion_orders');
        Schema::dropIfExists('agencies');
        Schema::dropIfExists('clients');
        Schema::dropIfExists('commercial_formats');
        Schema::dropIfExists('vehicles');
    }
};
