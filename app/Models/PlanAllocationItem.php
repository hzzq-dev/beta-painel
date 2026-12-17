<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanAllocationItem extends Model
{
    protected $fillable = [
        'plan_allocation_id',
        'period_index',
        'period_label',
        'vehicle_id',
        'vehicle_name',
        'price_table_id',
        'price_table_entry_id',
        'commercial_format_id',
        'entry_type',
        'item_name',
        'format_label',
        'duration_label',
        'conversion_multiplier',
        'frequency_schedule',
        'delivery_summary',
        'description',
        'quantity',
        'table_unit_price',
        'unit_price',
        'gross_total',
        'share_percent',
        'net_total',
        'is_locked',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'period_index' => 'integer',
            'conversion_multiplier' => 'decimal:4',
            'quantity' => 'decimal:2',
            'table_unit_price' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'gross_total' => 'decimal:2',
            'share_percent' => 'decimal:4',
            'net_total' => 'decimal:2',
            'is_locked' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function allocation(): BelongsTo
    {
        return $this->belongsTo(PlanAllocation::class, 'plan_allocation_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
