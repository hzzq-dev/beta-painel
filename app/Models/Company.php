<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    protected $fillable = [
        'code',
        'unit_code',
        'legal_name',
        'trade_name',
        'cnpj',
        'segment',
        'city',
        'state',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public static function segmentOptions(): array
    {
        return [
            'radio' => 'Rádio',
            'tv' => 'TV',
            'jornal' => 'Jornal',
            'internet' => 'Internet / Digital',
            'holding' => 'Matriz / Holding / Administrativo',
            'outro' => 'Outro',
        ];
    }

    public function getDisplayNameAttribute(): string
    {
        $prefix = $this->code ? "[{$this->code}] " : '';
        $base = $this->trade_name ?: $this->legal_name;

        return $this->cnpj ? "{$prefix}{$base} ({$this->cnpj})" : "{$prefix}{$base}";
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'company_id');
    }

    public function leaves(): HasMany
    {
        return $this->hasMany(EmployeeLeave::class, 'company_id');
    }
}
