<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AnnualPlan extends Model
{
    protected $fillable = [
        'executive_id', 'base_year', 'compare_year', 'group_name',
        'title', 'tags', 'executive_summary', 'highlights',
        'risks_attention', 'action_plan', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'executive_id' => 'integer',
            'base_year' => 'integer',
            'compare_year' => 'integer',
            'tags' => 'array',
        ];
    }

    public function months(): HasMany
    {
        return $this->hasMany(AnnualPlanMonth::class)->orderBy('month');
    }

    public function clientNotes(): HasMany
    {
        return $this->hasMany(AnnualPlanClientNote::class)->orderBy('client_name');
    }
}
