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
            if (! Schema::hasColumn('vehicles', 'sigla')) {
                $table->string('sigla', 60)->nullable()->after('slug');
            }
            if (! Schema::hasColumn('vehicles', 'group_name')) {
                $table->string('group_name', 60)->nullable()->after('media_type');
            }
            if (! Schema::hasColumn('vehicles', 'zip_code')) {
                $table->string('zip_code', 15)->nullable()->after('address');
            }
            if (! Schema::hasColumn('vehicles', 'city')) {
                $table->string('city', 100)->nullable()->after('zip_code');
            }
            if (! Schema::hasColumn('vehicles', 'state')) {
                $table->string('state', 2)->nullable()->after('city');
            }
            if (! Schema::hasColumn('vehicles', 'logo_mode')) {
                $table->string('logo_mode', 20)->default('imagem')->after('logo_path');
            }
        });

        DB::table('vehicles')->get()->each(function ($v) {
            $groupMap = [
                'jornal' => 'Jornal',
                'digital' => 'Digital',
                'radio' => 'Rádio',
                'tv' => 'TV',
                'grupo' => 'Rede',
            ];
            DB::table('vehicles')->where('id', $v->id)->update([
                'sigla' => $v->sigla ?: strtoupper($v->name),
                'group_name' => $v->group_name ?: ($groupMap[$v->media_type] ?? 'Jornal'),
            ]);
        });

        Schema::table('commercial_formats', function (Blueprint $table) {
            if (! Schema::hasColumn('commercial_formats', 'scope_type')) {
                $table->string('scope_type', 20)->default('veiculo')->after('id');
            }
            if (! Schema::hasColumn('commercial_formats', 'scope_group')) {
                $table->string('scope_group', 60)->nullable()->after('scope_type');
            }
        });

        Schema::table('commercial_formats', function (Blueprint $table) {
            $table->dropForeign(['vehicle_id']);
        });

        Schema::table('commercial_formats', function (Blueprint $table) {
            $table->unsignedBigInteger('vehicle_id')->nullable()->change();
            $table->foreign('vehicle_id')->references('id')->on('vehicles')->nullOnDelete();
        });

        Schema::table('clients', function (Blueprint $table) {
            if (! Schema::hasColumn('clients', 'code')) {
                $table->unsignedInteger('code')->nullable()->unique()->after('id');
            }
            if (! Schema::hasColumn('clients', 'birth_date')) {
                $table->date('birth_date')->nullable()->after('document');
            }
            if (! Schema::hasColumn('clients', 'email_nf')) {
                $table->string('email_nf')->nullable()->after('email');
            }
            if (! Schema::hasColumn('clients', 'email_billing')) {
                $table->string('email_billing')->nullable()->after('email_nf');
            }
            $table->string('document', 20)->nullable()->change();
        });

        $nextCode = (int) DB::table('clients')->max('code');
        DB::table('clients')->orderBy('id')->get()->each(function ($c) use (&$nextCode) {
            $updates = [];
            if (! $c->code) {
                $nextCode++;
                $updates['code'] = $nextCode;
            }
            if (! $c->email_nf && $c->email) {
                $updates['email_nf'] = $c->email;
            }
            if (! $c->email_billing && $c->email) {
                $updates['email_billing'] = $c->email;
            }
            if ($updates !== []) {
                DB::table('clients')->where('id', $c->id)->update($updates);
            }
        });

        Schema::table('agencies', function (Blueprint $table) {
            $table->string('cnpj', 20)->nullable()->change();
        });

        Schema::table('insertion_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('insertion_orders', 'sequential_number')) {
                $table->unsignedInteger('sequential_number')->nullable()->after('id');
            }
            if (! Schema::hasColumn('insertion_orders', 'manual_number')) {
                $table->boolean('manual_number')->default(false)->after('sequential_number');
            }
            if (! Schema::hasColumn('insertion_orders', 'product_name')) {
                $table->string('product_name')->nullable()->after('campaign_name');
            }
            if (! Schema::hasColumn('insertion_orders', 'start_date')) {
                $table->date('start_date')->nullable()->after('issue_date');
            }
            if (! Schema::hasColumn('insertion_orders', 'end_date')) {
                $table->date('end_date')->nullable()->after('start_date');
            }
            if (! Schema::hasColumn('insertion_orders', 'media_seller')) {
                $table->string('media_seller')->nullable()->after('payment_terms');
            }
            if (! Schema::hasColumn('insertion_orders', 'client_contact')) {
                $table->string('client_contact')->nullable()->after('media_seller');
            }
            if (! Schema::hasColumn('insertion_orders', 'vehicle_snapshot')) {
                $table->json('vehicle_snapshot')->nullable()->after('notes');
            }
            if (! Schema::hasColumn('insertion_orders', 'client_snapshot')) {
                $table->json('client_snapshot')->nullable()->after('vehicle_snapshot');
            }
            if (! Schema::hasColumn('insertion_orders', 'agency_snapshot')) {
                $table->json('agency_snapshot')->nullable()->after('client_snapshot');
            }
            $table->string('campaign_name')->nullable()->change();
        });

        Schema::table('insertion_orders', function (Blueprint $table) {
            $table->dropForeign(['vehicle_id']);
            $table->dropForeign(['client_id']);
        });

        Schema::table('insertion_orders', function (Blueprint $table) {
            $table->unsignedBigInteger('vehicle_id')->nullable()->change();
            $table->unsignedBigInteger('client_id')->nullable()->change();
            $table->foreign('vehicle_id')->references('id')->on('vehicles')->nullOnDelete();
            $table->foreign('client_id')->references('id')->on('clients')->nullOnDelete();
        });

        Schema::table('insertion_order_items', function (Blueprint $table) {
            if (! Schema::hasColumn('insertion_order_items', 'material')) {
                $table->string('material', 120)->nullable()->after('format_label');
            }
            if (! Schema::hasColumn('insertion_order_items', 'placement')) {
                $table->string('placement', 120)->nullable()->after('material');
            }
            $table->string('description')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('insertion_order_items', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['material', 'placement'],
                fn (string $c): bool => Schema::hasColumn('insertion_order_items', $c),
            ));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('insertion_orders', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['sequential_number', 'manual_number', 'product_name', 'start_date', 'end_date', 'media_seller', 'client_contact', 'vehicle_snapshot', 'client_snapshot', 'agency_snapshot'],
                fn (string $c): bool => Schema::hasColumn('insertion_orders', $c),
            ));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('clients', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['code', 'birth_date', 'email_nf', 'email_billing'],
                fn (string $c): bool => Schema::hasColumn('clients', $c),
            ));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('commercial_formats', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['scope_type', 'scope_group'],
                fn (string $c): bool => Schema::hasColumn('commercial_formats', $c),
            ));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['sigla', 'group_name', 'zip_code', 'city', 'state', 'logo_mode'],
                fn (string $c): bool => Schema::hasColumn('vehicles', $c),
            ));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
