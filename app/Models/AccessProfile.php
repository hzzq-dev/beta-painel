<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class AccessProfile extends Model
{
    public const CACHE_KEY = 'system_access_profiles_map_v1';

    protected static ?array $runtimeMap = null;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'badge_color',
        'is_super_admin',
        'is_system',
        'permissions',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_super_admin' => 'boolean',
            'is_system' => 'boolean',
            'permissions' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $profile): void {
            if (blank($profile->slug)) {
                $base = Str::slug((string) $profile->name, '_');
                $base = $base !== '' ? substr($base, 0, 50) : 'perfil';
                $candidate = $base;
                $i = 2;
                while (static::where('slug', $candidate)->exists()) {
                    $candidate = substr($base, 0, 46) . '_' . $i;
                    $i++;
                }
                $profile->slug = $candidate;
            }
        });

        static::deleting(function (self $profile): bool {
            if ($profile->is_system || $profile->slug === 'super_admin') {
                return false;
            }

            return true;
        });

        static::saved(fn () => static::flushCache());
        static::deleted(fn () => static::flushCache());
    }

    public static function permissionCatalog(): array
    {
        return [
            'portal_pi' => 'Portal: PI (Inclusão / Criação)',
            'portal_planning' => 'Portal: Planejamento & Propostas',
            'portal_allocations' => 'Portal: Gestão de Rateio',
            'portal_crm' => 'Portal: CRM Comercial',
            'portal_opec' => 'Portal: OPEC (Operações Comerciais)',
            'portal_finance' => 'Portal: Meu Financeiro',
            'admin_panel' => 'Admin: Acessar /admin',
            'admin_commercial' => 'Admin: Comercial (PIs, Metas e Relatório)',
            'admin_price_tables' => 'Admin: Tabelas de Preços',
            'admin_planning' => 'Admin: Planejamento (Propostas, Produtos e Fontes)',
            'admin_crm' => 'Admin: CRM (Atividades, Worklogs e Tabelas)',
            'admin_cadastros' => 'Admin: Cadastros (Clientes, Agências, Veículos, Formatos)',
            'admin_hr' => 'Admin: Gestão de Pessoas (Empresas e Férias/Ausências)',
            'admin_users' => 'Admin: Usuários (Cadastro e Fichas)',
            'manager_scope' => 'Escopo: Visão de Gerência / Equipe',
        ];
    }

    public static function shortLabels(): array
    {
        return [
            'portal_pi' => 'PI',
            'portal_planning' => 'Planejamento',
            'portal_allocations' => 'Rateio',
            'portal_crm' => 'CRM',
            'portal_opec' => 'OPEC',
            'portal_finance' => 'Financeiro',
            'admin_panel' => 'Painel /admin',
            'admin_commercial' => 'Adm Comercial',
            'admin_price_tables' => 'Tab. Preços',
            'admin_planning' => 'Adm Planej.',
            'admin_crm' => 'Adm CRM',
            'admin_cadastros' => 'Cadastros',
            'admin_hr' => 'Gestão Pessoas',
            'admin_users' => 'Usuários',
            'manager_scope' => 'Gerência',
        ];
    }

    public static function badgeColorOptions(): array
    {
        return [
            'danger' => 'Vermelho (Super Admin)',
            'warning' => 'Âmbar / Laranja',
            'primary' => 'Azul / Principal',
            'success' => 'Verde',
            'info' => 'Ciano / Claro',
            'gray' => 'Cinza (Neutro)',
        ];
    }

    public static function allCached(): array
    {
        if (static::$runtimeMap !== null) {
            return static::$runtimeMap;
        }

        try {
            $rows = Cache::remember(static::CACHE_KEY, 3600, function (): array {
                if (! Schema::hasTable('access_profiles')) {
                    return [];
                }

                return static::query()
                    ->orderBy('sort_order')
                    ->orderBy('name')
                    ->get()
                    ->mapWithKeys(fn (self $p) => [
                        $p->slug => [
                            'id' => $p->id,
                            'name' => $p->name,
                            'slug' => $p->slug,
                            'description' => $p->description,
                            'badge_color' => $p->badge_color ?: 'info',
                            'is_super_admin' => (bool) $p->is_super_admin,
                            'is_system' => (bool) $p->is_system,
                            'is_active' => (bool) $p->is_active,
                            'permissions' => is_array($p->permissions) ? $p->permissions : [],
                        ],
                    ])
                    ->all();
            });

            static::$runtimeMap = $rows;
        } catch (Throwable) {
            static::$runtimeMap = [];
        }

        return static::$runtimeMap;
    }

    public static function findCachedBySlug(?string $slug): ?array
    {
        if (! $slug) {
            return null;
        }

        $normalized = $slug === 'admin' ? 'super_admin' : $slug;
        $map = static::allCached();

        return $map[$normalized] ?? null;
    }

    public static function arrayHasPermission(array $perms, string $key): bool
    {
        if (array_key_exists($key, $perms)) {
            return (bool) $perms[$key];
        }

        return in_array($key, $perms, true);
    }

    public function hasPermission(string $key): bool
    {
        if ($this->is_super_admin) {
            return true;
        }

        return static::arrayHasPermission(is_array($this->permissions) ? $this->permissions : [], $key);
    }

    public function enabledShortLabels(): array
    {
        if ($this->is_super_admin) {
            return ['Acesso Total (Sistema Completo)'];
        }

        $perms = is_array($this->permissions) ? $this->permissions : [];
        $out = [];
        foreach (static::shortLabels() as $key => $label) {
            if (static::arrayHasPermission($perms, $key)) {
                $out[] = $label;
            }
        }

        return $out ?: ['Sem acesso ao sistema'];
    }

    public static function describeSlugPermissions(?string $slug): string
    {
        $row = static::findCachedBySlug($slug);
        if (! $row) {
            return 'Selecione um perfil para visualizar quais partes do sistema ele libera.';
        }
        if ($row['is_super_admin']) {
            return 'Acesso Total irrestrito a todos os módulos do Portal, Painel Admin, Perfis de Acesso, Módulos e Configurações.';
        }

        $perms = $row['permissions'] ?? [];
        $labels = [];
        foreach (static::permissionCatalog() as $key => $label) {
            if (static::arrayHasPermission($perms, $key)) {
                $labels[] = $label;
            }
        }

        return $labels === []
            ? 'Este perfil não libera acesso ao Portal nem ao Admin (apenas cadastro de RH).'
            : implode(' • ', $labels);
    }

    public static function optionsForSelect(bool $includeSuperAdmin = false): array
    {
        $map = static::allCached();
        $opts = [];
        foreach ($map as $slug => $row) {
            if (! $row['is_active']) {
                continue;
            }
            if ($row['is_super_admin'] && ! $includeSuperAdmin) {
                continue;
            }
            $opts[$slug] = $row['description']
                ? "{$row['name']} — {$row['description']}"
                : $row['name'];
        }

        return $opts;
    }

    public static function flushCache(): void
    {
        static::$runtimeMap = null;
        Cache::forget(static::CACHE_KEY);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'role', 'slug');
    }
}
