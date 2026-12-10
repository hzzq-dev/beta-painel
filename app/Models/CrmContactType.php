<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CrmContactType extends Model
{
    protected $fillable = ['name', 'sort_order', 'is_active'];

    protected $casts = [
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];
}