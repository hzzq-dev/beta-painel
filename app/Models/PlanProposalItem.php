<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanProposalItem extends Model
{
    protected $fillable = [
        'plan_proposal_product_id',
        'plan_product_item_id',
        'vehicle_id',
        'commercial_format_id',
        'channel',
        'title',
        'specifications',
        'quantity',
        'unit_label',
        'unit_value',
        'is_selected',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'unit_value' => 'decimal:2',
            'is_selected' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function proposalProduct(): BelongsTo
    {
        return $this->belongsTo(PlanProposalProduct::class, 'plan_proposal_product_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function commercialFormat(): BelongsTo
    {
        return $this->belongsTo(CommercialFormat::class);
    }
}