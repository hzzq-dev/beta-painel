<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PricingPlan extends Model
{
    protected $fillable = [
        'title', 'client_id', 'client_name', 'agency_id', 'agency_name',
        'executive_id', 'billing_mode', 'period_label', 'valid_until',
        'payment_terms', 'global_discount_percent', 'agency_commission_percent',
        'round_totals', 'notes', 'items',
        'subtotal_table', 'subtotal_after_item_discount',
        'total_gross', 'total_commission', 'total_net', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'valid_until' => 'date',
            'global_discount_percent' => 'float',
            'agency_commission_percent' => 'float',
            'round_totals' => 'boolean',
            'items' => 'array',
            'subtotal_table' => 'float',
            'subtotal_after_item_discount' => 'float',
            'total_gross' => 'float',
            'total_commission' => 'float',
            'total_net' => 'float',
        ];
    }

    public static function normalizeItems(array $raw): array
    {
        $out = [];
        foreach ($raw as $it) {
            if (! is_array($it)) {
                continue;
            }
            $billing = in_array($it['billing_type'] ?? '', ['insercao', 'cpm', 'pacote'], true)
                ? (string) $it['billing_type'] : 'insercao';
            $out[] = [
                'source' => ($it['source'] ?? 'table') === 'custom' ? 'custom' : 'table',
                'price_table_id' => ! empty($it['price_table_id']) ? (int) $it['price_table_id'] : null,
                'price_table_entry_id' => ! empty($it['price_table_entry_id']) ? (int) $it['price_table_entry_id'] : null,
                'price_table_title' => mb_substr(trim((string) ($it['price_table_title'] ?? '')), 0, 180),
                'vehicle_id' => ! empty($it['vehicle_id']) ? (int) $it['vehicle_id'] : null,
                'vehicle_name' => mb_substr(trim((string) ($it['vehicle_name'] ?? '')), 0, 150),
                'entry_type' => mb_substr(trim((string) ($it['entry_type'] ?? '')), 0, 40),
                'name' => mb_substr(trim((string) ($it['name'] ?? '')), 0, 255),
                'format_label' => mb_substr(trim((string) ($it['format_label'] ?? '')), 0, 120),
                'billing_type' => $billing,
                'duration_label' => mb_substr(trim((string) ($it['duration_label'] ?? '')), 0, 40),
                'multiplier' => max(0.01, (float) ($it['multiplier'] ?? 1)),
                'base_price' => max(0, round((float) ($it['base_price'] ?? 0), 2)),
                'quantity' => max(0, (float) ($it['quantity'] ?? 0)),
                'item_discount_percent' => min(100, max(0, (float) ($it['item_discount_percent'] ?? 0))),
                'period_label' => mb_substr(trim((string) ($it['period_label'] ?? '')), 0, 80),
                'observations' => mb_substr(trim((string) ($it['observations'] ?? '')), 0, 500),
            ];
        }

        return $out;
    }

    public static function computeSummary(array $items, float $globalDiscPct, float $commissionPct, bool $roundTotals = false): array
    {
        $dec = $roundTotals ? 0 : 2;
        $gDisc = min(100, max(0, $globalDiscPct));
        $comm = min(100, max(0, $commissionPct));

        $lines = [];
        $subTable = 0.0;
        $subAfterItem = 0.0;

        foreach ($items as $it) {
            $unit = round(((float) $it['base_price']) * ((float) $it['multiplier']), 2);
            $gross = $it['billing_type'] === 'cpm'
                ? round(($unit * (float) $it['quantity']) / 1000.0, 2)
                : round($unit * (float) $it['quantity'], 2);
            $after = round($gross * (1.0 - ((float) $it['item_discount_percent']) / 100.0), $dec);

            $lines[] = [
                'unit_applied' => $unit,
                'gross_table' => $gross,
                'after_item_discount' => $after,
            ];
            $subTable += $gross;
            $subAfterItem += $after;
        }

        $subTable = round($subTable, 2);
        $subAfterItem = round($subAfterItem, $dec);
        $discItemsVal = round($subTable - $subAfterItem, 2);
        $discGlobalVal = round($subAfterItem * ($gDisc / 100.0), $dec);
        $totalGross = round($subAfterItem - $discGlobalVal, $dec);
        $totalComm = round($totalGross * ($comm / 100.0), $dec);
        $totalNet = round($totalGross - $totalComm, $dec);
        $savingsPct = $subTable > 0 ? ($subTable - $totalGross) / $subTable : 0.0;

        return [
            'lines' => $lines,
            'subtotal_table' => $subTable,
            'discount_items_value' => $discItemsVal,
            'subtotal_after_item_discount' => $subAfterItem,
            'discount_global_value' => $discGlobalVal,
            'total_gross' => $totalGross,
            'total_commission' => $totalComm,
            'total_net' => $totalNet,
            'savings_fraction' => $savingsPct,
        ];
    }

    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function agency(): BelongsTo { return $this->belongsTo(Agency::class); }
    public function executive(): BelongsTo { return $this->belongsTo(User::class, 'executive_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }

    public function allocations(): HasMany { return $this->hasMany(PlanAllocation::class, 'pricing_plan_id'); }
    public function latestAllocation(): HasOne { return $this->hasOne(PlanAllocation::class, 'pricing_plan_id')->latestOfMany('id'); }
}
