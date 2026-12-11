<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PriceTable extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'vehicle_id',
        'title',
        'region_label',
        'valid_from',
        'valid_until',
        'payment_terms',
        'general_conditions',
        'notes',
        'source_pdf_path',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'valid_from' => 'date',
            'valid_until' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(PriceTableEntry::class)->orderBy('sort_order')->orderBy('id');
    }

    public function conversions(): HasMany
    {
        return $this->hasMany(PriceTableConversion::class)->orderBy('sort_order')->orderBy('id');
    }

    public static function defaultConversions(): array
    {
        return [
            ['duration_label' => '05"', 'multiplier' => 0.40, 'notes' => 'Valor do comercial de 30" x 0,4', 'sort_order' => 1],
            ['duration_label' => '15"', 'multiplier' => 0.80, 'notes' => 'Valor do comercial de 30" x 0,8', 'sort_order' => 2],
            ['duration_label' => '20"', 'multiplier' => 0.90, 'notes' => 'Valor do comercial de 30" x 0,9', 'sort_order' => 3],
            ['duration_label' => '45"', 'multiplier' => 1.50, 'notes' => 'Valor do comercial de 30" x 1,5', 'sort_order' => 4],
            ['duration_label' => '60"', 'multiplier' => 1.80, 'notes' => 'Valor do comercial de 30" x 1,8', 'sort_order' => 5],
            ['duration_label' => '90"', 'multiplier' => 2.80, 'notes' => 'Valor do comercial de 30" x 2,8', 'sort_order' => 6],
            ['duration_label' => '120"', 'multiplier' => 3.60, 'notes' => 'Valor do comercial de 30" x 3,6', 'sort_order' => 7],
        ];
    }

    public function syncToPlanProducts(): int
    {
        $count = 0;

        foreach ($this->entries()->where('is_active', true)->get() as $entry) {
            $category = match ($entry->entry_type) {
                'patrocinio_programa', 'patrocinio_quadro' => 'patrocinio',
                'rede_especial' => 'combo',
                default => 'midia_avulsa',
            };

            $pricingMode = match ($entry->entry_type) {
                'patrocinio_programa', 'patrocinio_quadro', 'rede_especial' => 'monthly',
                default => 'per_action',
            };

            $product = PlanProduct::withTrashed()->firstOrNew([
                'vehicle_id' => $entry->vehicle_id ?: $this->vehicle_id,
                'name' => $entry->name,
            ]);

            if ($product->trashed()) {
                $product->restore();
            }

            $product->fill([
                'category' => $category,
                'region_scope' => $this->region_label,
                'valid_from' => $this->valid_from,
                'valid_until' => $this->valid_until,
                'determination' => $entry->format_label,
                'frequency_schedule' => trim(($entry->frequency_schedule ? $entry->frequency_schedule . ' • ' : '') . ($entry->time_slot ?? '')),
                'pricing_mode' => $pricingMode,
                'base_table_price' => $entry->base_price,
                'quota_notes' => $entry->quota_label ? 'Cota: ' . $entry->quota_label : null,
                'allow_partial_selection' => true,
                'default_observations' => $entry->observations ?: $this->general_conditions,
                'is_active' => true,
            ]);
            $product->save();

            $deliverySummary = collect([
                $entry->daily_delivery ? 'Diário: ' . $entry->daily_delivery : null,
                $entry->monthly_delivery ? 'Mensal: ' . $entry->monthly_delivery : null,
            ])->filter()->implode(' | ');

            $item = $product->items()->firstOrNew([
                'title' => $entry->name . ($entry->format_label ? ' (' . $entry->format_label . ')' : ''),
            ]);

            $item->fill([
                'vehicle_id' => $entry->vehicle_id ?: $this->vehicle_id,
                'commercial_format_id' => $entry->commercial_format_id,
                'channel' => 'radio',
                'specifications' => $entry->observations,
                'slide_template_path' => $entry->slide_template_path,
                'delivery_summary' => $deliverySummary ?: null,
                'quantity' => 1,
                'unit_label' => $entry->entry_type === 'avulso' ? 'inserção' : 'cota/mês',
                'unit_value' => $entry->base_price,
                'is_optional' => true,
                'sort_order' => $entry->sort_order,
            ]);
            $item->save();

            $count++;
        }

        return $count;
    }
}