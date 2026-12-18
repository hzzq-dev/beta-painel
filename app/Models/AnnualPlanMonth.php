<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnnualPlanMonth extends Model
{
    protected $fillable = [
        'annual_plan_id', 'month',
        'base_target_override', 'base_billed_override',
        'compare_target_override', 'compare_billed_override',
        'tags', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'month' => 'integer',
            'base_target_override' => 'float',
            'base_billed_override' => 'float',
            'compare_target_override' => 'float',
            'compare_billed_override' => 'float',
            'tags' => 'array',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(AnnualPlan::class, 'annual_plan_id');
    }
}
