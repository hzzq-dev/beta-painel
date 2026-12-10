<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Agency extends Model
{
    protected $fillable = [
        'cnpj',
        'name',
        'trade_name',
        'state_registration',
        'default_commission_percent',
        'contact_name',
        'email',
        'phone',
        'zip_code',
        'address',
        'city',
        'state',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'default_commission_percent' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function insertionOrders(): HasMany
    {
        return $this->hasMany(InsertionOrder::class);
    }

    public static function fantasyColumn(): ?string
    {
        static $resolved = false;
        static $column = null;

        if (! $resolved) {
            foreach (['trade_name', 'fantasy_name', 'nome_fantasia', 'fantasia', 'short_name', 'alias'] as $col) {
                if (Schema::hasColumn('agencies', $col)) {
                    $column = $col;
                    break;
                }
            }
            $resolved = true;
        }

        return $column;
    }

    public function getDisplayNameAttribute(): string
    {
        foreach (['trade_name', 'fantasy_name', 'nome_fantasia', 'fantasia', 'short_name', 'alias'] as $col) {
            $val = trim((string) ($this->attributes[$col] ?? ''));
            if ($val !== '') {
                return $val;
            }
        }

        return trim((string) ($this->attributes['name'] ?? ''));
    }
}
