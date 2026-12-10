<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CrmWorklog extends Model
{
    protected $fillable = [
        'user_id',
        'work_date',
        'started_at',
        'lunch_start_at',
        'lunch_end_at',
        'ended_at',
        'crm_justification_id',
        'notes',
    ];

    protected $casts = [
        'work_date' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function justification(): BelongsTo
    {
        return $this->belongsTo(CrmJustification::class, 'crm_justification_id');
    }
}