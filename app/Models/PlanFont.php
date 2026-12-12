<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class PlanFont extends Model
{
    protected $fillable = [
        'name',
        'family_name',
        'usage_role',
        'file_path',
        'font_weight',
        'font_style',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public static function roleOptions(): array
    {
        return [
            'heading' => 'Títulos / Destaques (padrão: Montserrat)',
            'condensed' => 'Subtítulos / Rótulos (padrão: Roboto Condensed)',
            'body' => 'Corpo / Textos (padrão: Avant Garde Md BT)',
            'extra' => 'Fonte Extra (disponível para prévia/CSS)',
        ];
    }

    public static function familyForRole(string $role, string $fallback): string
    {
        try {
            if (! Schema::hasTable('plan_fonts')) {
                return $fallback;
            }
            $font = self::where('is_active', true)
                ->where('usage_role', $role)
                ->latest('id')
                ->first();

            return filled($font?->family_name) ? (string) $font->family_name : $fallback;
        } catch (\Throwable) {
            return $fallback;
        }
    }

    public function cssFormat(): string
    {
        $ext = strtolower(pathinfo((string) $this->file_path, PATHINFO_EXTENSION));

        return match ($ext) {
            'otf' => 'opentype',
            'woff2' => 'woff2',
            'woff' => 'woff',
            default => 'truetype',
        };
    }
}