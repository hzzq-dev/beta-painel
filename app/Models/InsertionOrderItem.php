<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InsertionOrderItem extends Model
{
    protected $fillable = [
        'insertion_order_id',
        'vehicle_id',
        'commercial_format_id',
        'description',
        'format_label',
        'material',
        'placement',
        'pricing_model',
        'delivery_channel',
        'impressions',
        'start_date',
        'end_date',
        'unit_price',
        'discount_percent',
        'days',
        'total_insertions',
        'total_price',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'impressions' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'unit_price' => 'decimal:2',
            'discount_percent' => 'decimal:2',
            'total_price' => 'decimal:2',
            'days' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $item): void {
            $model = $item->pricing_model ?: 'insercao';
            $item->pricing_model = $model;

            if ($model === 'cpm') {
                $impressions = max(0, (int) ($item->impressions ?? 0));
                $item->impressions = $impressions;
                $item->total_insertions = 0;
                $gross = (float) $item->unit_price * ($impressions / 1000);
            } elseif ($model === 'pacote') {
                $item->total_insertions = 1;
                $gross = (float) $item->unit_price;
            } else {
                $days = is_array($item->days) ? $item->days : [];
                if ($days === []) {
                    $insertions = 0;
                } elseif (array_is_list($days)) {
                    $insertions = count($days);
                } else {
                    $insertions = array_sum(array_map('intval', $days));
                }
                $item->total_insertions = max(0, $insertions);
                $gross = (float) $item->unit_price * $item->total_insertions;
            }

            $item->total_price = round($gross * (1 - ((float) $item->discount_percent / 100)), 2);
        });

        static::saved(fn (self $item) => $item->insertionOrder?->recalculateTotals());
        static::deleted(fn (self $item) => $item->insertionOrder?->recalculateTotals());
    }

    public function insertionOrder(): BelongsTo
    {
        return $this->belongsTo(InsertionOrder::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function commercialFormat(): BelongsTo
    {
        return $this->belongsTo(CommercialFormat::class);
    }
}
