<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PlanPautaShare extends Model
{
    protected $table = 'plan_pauta_shares';

    protected $fillable = [
        'token',
        'is_enabled',
        'title',
        'views',
        'last_viewed_at',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'views' => 'integer',
            'last_viewed_at' => 'datetime',
        ];
    }

    public static function current(): self
    {
        $row = static::query()->first();
        if (! $row) {
            $row = static::create([
                'token' => Str::random(48),
                'is_enabled' => false,
                'title' => 'Pauta Planejamento',
            ]);
        }

        return $row;
    }
}
