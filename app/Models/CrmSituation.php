<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CrmSituation extends Model
{
    protected $fillable = [
        'name',
        'color',
        'requires_followup',
        'is_closed_deal',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'requires_followup' => 'boolean',
        'is_closed_deal' => 'boolean',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];
}