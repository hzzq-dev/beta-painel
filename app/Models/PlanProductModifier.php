<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanProductModifier extends Model
{
    protected $fillable = [
        'plan_product_id',
        'label',
        'modifier_type',
        'value',
        'notes',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(PlanProduct::class, 'plan_product_id');
    }

    public static function typeOptions(): array
    {
        return [
            'percent_add' => 'Acréscimo Percentual (+%)',
            'percent_discount' => 'Desconto Percentual (-%)',
            'fixed_add' => 'Acréscimo Valor Fixo (+R$)',
            'fixed_discount' => 'Desconto Valor Fixo (-R$)',
        ];
    }
}