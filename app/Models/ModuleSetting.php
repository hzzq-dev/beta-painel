<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ModuleSetting extends Model
{
    public const CACHE_KEY = 'system_module_settings_map_v3';

    protected static ?array $runtimeData = null;

    protected $fillable = [
        'key',
        'is_enabled',
        'value',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
        ];
    }

    public static function defaults(): array
    {
        return [
            // Módulos principais do Portal
            'module_pi' => true,
            'module_planning' => true,
            'portal_planning_proposal_generator' => false,
            'portal_planning_studio' => true,
            'portal_planning_pricing' => true,
            'portal_planning_annual' => true,
            'module_allocations' => true,
            'module_crm' => true,
            'module_opec' => true,
            'portal_opec_editais' => true,
            'portal_opec_gam' => true,
            'module_finance' => true,

            // Menus do Painel Admin (controle granular)
            'admin_price_tables' => true,
            'admin_planning_proposals' => true,
            'admin_planning_products' => true,
            'admin_planning_fonts' => true,
            'admin_commercial' => true,
            'admin_cadastros' => true,
            'admin_hr' => true,

            // Comportamento e identidade
            'block_hidden_module_routes' => true,
            'show_logo_in_admin' => true,
        ];
    }

    public static function valueDefaults(): array
    {
        return [
            'portal_logo_path' => null,
            'portal_brand_name' => 'Rede Pampa',
            'portal_brand_subtitle' => 'Portal Comercial',
            'pwa_app_name' => null,
            'pwa_short_name' => null,
            'pwa_icon_path' => null,
            'pwa_theme_color' => '#0f172a',
            'pwa_icon_bg_color' => 'auto',
            'pwa_start_url' => '/',
        ];
    }

    protected static function loadAll(): array
    {
        if (static::$runtimeData !== null) {
            return static::$runtimeData;
        }

        $boolDefaults = static::defaults();
        $valDefaults = static::valueDefaults();
        $boolKeys = array_keys($boolDefaults);
        $valKeys = array_keys($valDefaults);

        try {
            $stored = Cache::remember(static::CACHE_KEY, 3600, function () use ($boolKeys, $valKeys): array {
                if (! Schema::hasTable('module_settings')) {
                    return ['bools' => [], 'values' => []];
                }

                $hasValue = Schema::hasColumn('module_settings', 'value');
                $cols = $hasValue ? ['key', 'is_enabled', 'value'] : ['key', 'is_enabled'];
                $rows = static::query()->get($cols);

                $bools = [];
                $values = [];
                foreach ($rows as $row) {
                    if (in_array($row->key, $boolKeys, true)) {
                        $bools[$row->key] = (bool) $row->is_enabled;
                    }
                    if ($hasValue && in_array($row->key, $valKeys, true)) {
                        $values[$row->key] = $row->value;
                    }
                }

                return ['bools' => $bools, 'values' => $values];
            });

            static::$runtimeData = [
                'bools' => array_merge($boolDefaults, $stored['bools'] ?? []),
                'values' => array_merge($valDefaults, $stored['values'] ?? []),
            ];
        } catch (Throwable) {
            static::$runtimeData = [
                'bools' => $boolDefaults,
                'values' => $valDefaults,
            ];
        }

        return static::$runtimeData;
    }

    public static function allStates(): array
    {
        return static::loadAll()['bools'];
    }

    public static function allFormState(): array
    {
        $all = static::loadAll();

        return array_merge($all['bools'], $all['values']);
    }

    public static function isEnabled(string $key, bool $default = true): bool
    {
        $states = static::allStates();

        return (bool) ($states[$key] ?? $default);
    }

    public static function getValue(string $key, ?string $default = null): ?string
    {
        $values = static::loadAll()['values'];
        $val = $values[$key] ?? null;

        if ($val === null || $val === '') {
            return $default;
        }

        return (string) $val;
    }

    public static function portalLogoUrl(): ?string
    {
        $uploaded = static::getValue('portal_logo_path');
        if (filled($uploaded)) {
            $rel = ltrim((string) $uploaded, '/');
            if (Storage::disk('public')->exists($rel)) {
                $fullPath = Storage::disk('public')->path($rel);
                $ver = is_file($fullPath) ? filemtime($fullPath) : time();

                return asset('storage/' . $rel) . '?v=' . $ver;
            }
        }

        foreach (['images/portal-logo.svg', 'images/portal-logo.png', 'images/portal-logo.webp', 'images/portal-logo.jpg'] as $cand) {
            if (is_file(public_path($cand))) {
                return asset($cand) . '?v=' . filemtime(public_path($cand));
            }
            if (is_file(base_path($cand))) {
                return url($cand) . '?v=' . filemtime(base_path($cand));
            }
        }

        return null;
    }

    public static function setStates(array $states, ?int $userId = null): void
    {
        foreach (static::defaults() as $key => $defaultVal) {
            $val = array_key_exists($key, $states) ? (bool) $states[$key] : $defaultVal;

            static::updateOrCreate(
                ['key' => $key],
                [
                    'is_enabled' => $val,
                    'updated_by' => $userId,
                ]
            );
        }

        if (Schema::hasColumn('module_settings', 'value')) {
            foreach (static::valueDefaults() as $key => $defaultVal) {
                $raw = array_key_exists($key, $states) ? $states[$key] : $defaultVal;
                if (is_array($raw)) {
                    $raw = reset($raw) ?: null;
                }
                $strVal = ($raw === null || $raw === '') ? null : (string) $raw;

                static::updateOrCreate(
                    ['key' => $key],
                    [
                        'is_enabled' => true,
                        'value' => $strVal,
                        'updated_by' => $userId,
                    ]
                );
            }
        }

        static::flushCache();
    }

    public static function flushCache(): void
    {
        static::$runtimeData = null;
        Cache::forget(static::CACHE_KEY);
        Cache::forget('system_module_settings_map_v2');
        Cache::forget('system_module_settings_map_v1');
    }
}
