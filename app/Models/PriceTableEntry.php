<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PriceTableEntry extends Model
{
    protected $fillable = [
        'price_table_id',
        'vehicle_id',
        'commercial_format_id',
        'entry_type',
        'name',
        'format_label',
        'frequency_schedule',
        'time_slot',
        'quota_label',
        'daily_delivery',
        'monthly_delivery',
        'base_price',
        'slide_template_path',
        'observations',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:2',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function priceTable(): BelongsTo
    {
        return $this->belongsTo(PriceTable::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function commercialFormat(): BelongsTo
    {
        return $this->belongsTo(CommercialFormat::class);
    }

    public static function entryTypeOptions(): array
    {
        return [
            'avulso' => 'Mídia / Comercial Avulso',
            'patrocinio_programa' => 'Patrocínio de Programa',
            'patrocinio_quadro' => 'Patrocínio de Quadro / Produto / Comentário',
            'rede_especial' => 'Pacote / Rede Especial',
        ];
    }
}