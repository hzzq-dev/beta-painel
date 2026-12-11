<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InvoicingType extends Model
{
    protected $fillable = [
        'name',
        'color',
        'counts_for_goal',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'counts_for_goal' => 'boolean',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function insertionOrders(): HasMany
    {
        return $this->hasMany(InsertionOrder::class);
    }

    public static function activeOptions(): array
    {
        return self::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    public static function defaultId(): ?int
    {
        $normal = self::where('is_active', true)
            ->where('name', 'Normal')
            ->value('id');

        if ($normal) {
            return (int) $normal;
        }

        $first = self::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->value('id');

        return $first ? (int) $first : null;
    }
}