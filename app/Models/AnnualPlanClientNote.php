<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnnualPlanClientNote extends Model
{
    protected $fillable = [
        'annual_plan_id', 'client_id', 'client_name',
        'base_billed_override', 'compare_billed_override', 'next_year_goal',
        'tags', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'client_id' => 'integer',
            'base_billed_override' => 'float',
            'compare_billed_override' => 'float',
            'next_year_goal' => 'float',
            'tags' => 'array',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(AnnualPlan::class, 'annual_plan_id');
    }
}
