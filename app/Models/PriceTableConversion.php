<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PriceTableConversion extends Model
{
    protected $fillable = [
        'price_table_id',
        'duration_label',
        'multiplier',
        'notes',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'multiplier' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    public function priceTable(): BelongsTo
    {
        return $this->belongsTo(PriceTable::class);
    }
}