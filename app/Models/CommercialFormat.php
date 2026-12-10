<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommercialFormat extends Model
{
    protected $fillable = [
        'scope_type',
        'scope_group',
        'vehicle_id',
        'vehicle_ids',
        'code',
        'name',
        'unit_type',
        'dimensions_or_duration',
        'table_price',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'vehicle_ids' => 'array',
            'table_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function getScopeLabelAttribute(): string
    {
        if ($this->scope_type === 'todos') {
            return 'Todos os Veículos';
        }
        if ($this->scope_type === 'grupo') {
            return 'Grupo: ' . ($this->scope_group ?: 'Geral');
        }

        return 'Veículo: ' . ($this->vehicle?->name ?? '—');
    }
}
