<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('access_profiles')) {
            Schema::create('access_profiles', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120);
                $table->string('slug', 60)->unique();
                $table->string('description', 255)->nullable();
                $table->string('badge_color', 20)->default('info');
                $table->boolean('is_super_admin')->default(false);
                $table->boolean('is_system')->default(false);
                $table->json('permissions')->nullable();
                $table->unsignedInteger('sort_order')->default(10);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'use_custom_permissions')) {
                $table->boolean('use_custom_permissions')->default(false)->after('can_access_hr');
            }
            if (! Schema::hasColumn('users', 'custom_permissions')) {
                $table->json('custom_permissions')->nullable()->after('use_custom_permissions');
            }
        });

        $now = now();
        $defaults = [
            [
                'slug' => 'super_admin',
                'name' => 'Super Admin',
                'description' => 'Acesso total ao Portal, Admin, Perfis de Acesso, Módulos e Configurações.',
                'badge_color' => 'danger',
                'is_super_admin' => true,
                'is_system' => true,
                'sort_order' => 1,
                'permissions' => [
                    'portal_pi' => true,
                    'portal_planning' => true,
                    'portal_allocations' => true,
                    'portal_crm' => true,
                    'portal_finance' => true,
                    'admin_panel' => true,
                    'admin_commercial' => true,
                    'admin_price_tables' => true,
                    'admin_planning' => true,
                    'admin_crm' => true,
                    'admin_cadastros' => true,
                    'admin_hr' => true,
                    'admin_users' => true,
                    'manager_scope' => true,
                ],
            ],
            [
                'slug' => 'commercial_admin',
                'name' => 'Admin Comercial',
                'description' => 'Administração comercial (/admin Comercial, Tabelas, Cadastros) e Portal Comercial.',
                'badge_color' => 'warning',
                'is_super_admin' => false,
                'is_system' => false,
                'sort_order' => 2,
                'permissions' => [
                    'portal_pi' => true,
                    'portal_planning' => false,
                    'portal_allocations' => true,
                    'portal_crm' => true,
                    'portal_finance' => true,
                    'admin_panel' => true,
                    'admin_commercial' => true,
                    'admin_price_tables' => true,
                    'admin_planning' => false,
                    'admin_crm' => true,
                    'admin_cadastros' => true,
                    'admin_hr' => false,
                    'admin_users' => true,
                    'manager_scope' => true,
                ],
            ],
            [
                'slug' => 'planning_admin',
                'name' => 'Admin Planejamento',
                'description' => 'Administração de Planejamento, Tabelas de Preços e Portal Planejamento.',
                'badge_color' => 'success',
                'is_super_admin' => false,
                'is_system' => false,
                'sort_order' => 3,
                'permissions' => [
                    'portal_pi' => false,
                    'portal_planning' => true,
                    'portal_allocations' => true,
                    'portal_crm' => false,
                    'portal_finance' => false,
                    'admin_panel' => true,
                    'admin_commercial' => false,
                    'admin_price_tables' => true,
                    'admin_planning' => true,
                    'admin_crm' => false,
                    'admin_cadastros' => true,
                    'admin_hr' => false,
                    'admin_users' => true,
                    'manager_scope' => true,
                ],
            ],
            [
                'slug' => 'hr_admin',
                'name' => 'RH / Gestão de Pessoas',
                'description' => 'Acesso ao módulo Gestão de Pessoas (/admin Usuários, Empresas e Férias/Ausências).',
                'badge_color' => 'primary',
                'is_super_admin' => false,
                'is_system' => false,
                'sort_order' => 4,
                'permissions' => [
                    'portal_pi' => false,
                    'portal_planning' => false,
                    'portal_allocations' => false,
                    'portal_crm' => false,
                    'portal_finance' => false,
                    'admin_panel' => true,
                    'admin_commercial' => false,
                    'admin_price_tables' => false,
                    'admin_planning' => false,
                    'admin_crm' => false,
                    'admin_cadastros' => false,
                    'admin_hr' => true,
                    'admin_users' => true,
                    'manager_scope' => false,
                ],
            ],
            [
                'slug' => 'manager',
                'name' => 'Gerência Comercial',
                'description' => 'Portal Comercial completo com visão de equipe e acesso administrativo comercial.',
                'badge_color' => 'primary',
                'is_super_admin' => false,
                'is_system' => false,
                'sort_order' => 5,
                'permissions' => [
                    'portal_pi' => true,
                    'portal_planning' => false,
                    'portal_allocations' => true,
                    'portal_crm' => true,
                    'portal_finance' => true,
                    'admin_panel' => true,
                    'admin_commercial' => true,
                    'admin_price_tables' => true,
                    'admin_planning' => false,
                    'admin_crm' => true,
                    'admin_cadastros' => true,
                    'admin_hr' => true,
                    'admin_users' => true,
                    'manager_scope' => true,
                ],
            ],
            [
                'slug' => 'executive',
                'name' => 'Executivo de Contas',
                'description' => 'Portal PI, Gestão de Rateio, CRM e Meu Financeiro.',
                'badge_color' => 'info',
                'is_super_admin' => false,
                'is_system' => false,
                'sort_order' => 6,
                'permissions' => [
                    'portal_pi' => true,
                    'portal_planning' => false,
                    'portal_allocations' => true,
                    'portal_crm' => true,
                    'portal_finance' => true,
                    'admin_panel' => false,
                    'admin_commercial' => false,
                    'admin_price_tables' => false,
                    'admin_planning' => false,
                    'admin_crm' => false,
                    'admin_cadastros' => false,
                    'admin_hr' => false,
                    'admin_users' => false,
                    'manager_scope' => false,
                ],
            ],
            [
                'slug' => 'planner',
                'name' => 'Analista de Planejamento',
                'description' => 'Portal Planejamento e Gestão de Rateio.',
                'badge_color' => 'success',
                'is_super_admin' => false,
                'is_system' => false,
                'sort_order' => 7,
                'permissions' => [
                    'portal_pi' => false,
                    'portal_planning' => true,
                    'portal_allocations' => true,
                    'portal_crm' => false,
                    'portal_finance' => false,
                    'admin_panel' => false,
                    'admin_commercial' => false,
                    'admin_price_tables' => false,
                    'admin_planning' => false,
                    'admin_crm' => false,
                    'admin_cadastros' => false,
                    'admin_hr' => false,
                    'admin_users' => false,
                    'manager_scope' => false,
                ],
            ],
            [
                'slug' => 'collaborator',
                'name' => 'Colaborador (Sem Acesso ao Portal)',
                'description' => 'Apenas cadastro de Gestão de Pessoas / RH, sem login no sistema.',
                'badge_color' => 'gray',
                'is_super_admin' => false,
                'is_system' => false,
                'sort_order' => 8,
                'permissions' => [],
            ],
        ];

        foreach ($defaults as $row) {
            if (! DB::table('access_profiles')->where('slug', $row['slug'])->exists()) {
                DB::table('access_profiles')->insert([
                    'name' => $row['name'],
                    'slug' => $row['slug'],
                    'description' => $row['description'],
                    'badge_color' => $row['badge_color'],
                    'is_super_admin' => $row['is_super_admin'],
                    'is_system' => $row['is_system'],
                    'permissions' => json_encode($row['permissions']),
                    'sort_order' => $row['sort_order'],
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('access_profiles');
    }
};
