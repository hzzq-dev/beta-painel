<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanProductItem extends Model
{
    protected $fillable = [
        'plan_product_id',
        'vehicle_id',
        'commercial_format_id',
        'channel',
        'title',
        'specifications',
        'slide_template_path',
        'delivery_summary',
        'quantity',
        'unit_label',
        'unit_value',
        'is_optional',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'unit_value' => 'decimal:2',
            'is_optional' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(PlanProduct::class, 'plan_product_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function commercialFormat(): BelongsTo
    {
        return $this->belongsTo(CommercialFormat::class);
    }

    public static function channelOptions(): array
    {
        return [
            'radio' => 'Rádio (On-Air)',
            'tv' => 'TV',
            'jornal' => 'Jornal Impresso',
            'digital' => 'Portal / Site',
            'youtube' => 'YouTube / Live',
            'redes_sociais' => 'Redes Sociais (Instagram / Facebook / X)',
            'presencial' => 'Ação Presencial / Blitz / Estrutura',
        ];
    }
}