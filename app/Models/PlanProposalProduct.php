<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlanProposalProduct extends Model
{
    protected $fillable = [
        'plan_proposal_id',
        'plan_product_id',
        'vehicle_id',
        'name',
        'category',
        'determination',
        'frequency_schedule',
        'hosts_cast',
        'editorial_synopsis',
        'selected_quota',
        'pricing_mode',
        'quantity_multiplier',
        'base_price',
        'negotiated_price',
        'net_talent_fee',
        'is_partial',
        'include_vehicle_institutional',
        'observations',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'quantity_multiplier' => 'decimal:2',
            'base_price' => 'decimal:2',
            'negotiated_price' => 'decimal:2',
            'net_talent_fee' => 'decimal:2',
            'is_partial' => 'boolean',
            'include_vehicle_institutional' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(PlanProposal::class, 'plan_proposal_id');
    }

    public function catalogProduct(): BelongsTo
    {
        return $this->belongsTo(PlanProduct::class, 'plan_product_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PlanProposalItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function modifiers(): HasMany
    {
        return $this->hasMany(PlanProposalModifier::class)->orderBy('sort_order')->orderBy('id');
    }

    public function computedTotal(): float
    {
        $mult = max(0.01, (float) ($this->quantity_multiplier ?: 1));
        $base = round(((float) $this->negotiated_price) * $mult, 2);
        if ($base <= 0) {
            $sum = 0.0;
            foreach ($this->items as $it) {
                if ($it->is_selected && (float) $it->unit_value > 0) {
                    $qty = (float) $it->quantity > 0 ? (float) $it->quantity : 1.0;
                    $sum += ((float) $it->unit_value) * $qty;
                }
            }
            $base = round($sum * $mult, 2);
        }

        $modDelta = 0.0;
        foreach ($this->modifiers as $mod) {
            if (! $mod->is_applied) {
                continue;
            }
            $val = (float) $mod->value;
            $modDelta += match ($mod->modifier_type) {
                'percent_add' => round($base * ($val / 100), 2),
                'percent_discount' => -round($base * ($val / 100), 2),
                'fixed_add' => round($val, 2),
                'fixed_discount' => -round($val, 2),
                default => 0.0,
            };
        }

        return max(0.0, round($base + $modDelta, 2));
    }
}