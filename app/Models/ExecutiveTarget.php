<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExecutiveTarget extends Model
{
    protected $fillable = [
        'user_id',
        'reference_month',
        'reference_year',
        'group_name',
        'target_amount',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'reference_month' => 'integer',
            'reference_year' => 'integer',
            'target_amount' => 'decimal:2',
        ];
    }

    public function executive(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
