<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanProposalModifier extends Model
{
    protected $fillable = [
        'plan_proposal_product_id',
        'plan_product_modifier_id',
        'label',
        'modifier_type',
        'value',
        'is_applied',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'is_applied' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function proposalProduct(): BelongsTo
    {
        return $this->belongsTo(PlanProposalProduct::class, 'plan_proposal_product_id');
    }
}