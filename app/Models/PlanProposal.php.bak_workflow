<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PlanProposal extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'proposal_number',
        'sequential_number',
        'reference_year',
        'client_id',
        'client_name',
        'agency_id',
        'agency_name',
        'executive_id',
        'created_by',
        'title',
        'campaign_name',
        'period_label',
        'start_date',
        'end_date',
        'valid_until',
        'billing_type',
        'discount_percent',
        'payment_terms',
        'objective_briefing',
        'general_observations',
        'gross_total',
        'modifiers_total',
        'net_total',
        'status',
        'approved_at',
        'converted_at',
    ];

    protected function casts(): array
    {
        return [
            'sequential_number' => 'integer',
            'reference_year' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'valid_until' => 'date',
            'discount_percent' => 'decimal:2',
            'gross_total' => 'decimal:2',
            'modifiers_total' => 'decimal:2',
            'net_total' => 'decimal:2',
            'approved_at' => 'datetime',
            'converted_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

    public function executive(): BelongsTo
    {
        return $this->belongsTo(User::class, 'executive_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function products(): HasMany
    {
        return $this->hasMany(PlanProposalProduct::class)->orderBy('sort_order')->orderBy('id');
    }

    public function insertionOrders(): HasMany
    {
        return $this->hasMany(InsertionOrder::class, 'plan_proposal_id');
    }

    public static function statusOptions(): array
    {
        return [
            'draft' => 'Rascunho',
            'sent' => 'Enviada ao Cliente',
            'approved' => 'Aprovada',
            'converted' => 'Convertida em PI(s)',
            'rejected' => 'Declinada',
        ];
    }

    public static function nextSequenceForYear(int $year): int
    {
        $max = (int) self::withTrashed()
            ->where('reference_year', $year)
            ->max('sequential_number');

        return $max + 1;
    }

    public function recalculateTotals(): void
    {
        $this->loadMissing(['products.items', 'products.modifiers']);

        $gross = 0.0;
        $modDeltaTotal = 0.0;

        foreach ($this->products as $prod) {
            $mult = max(0.01, (float) ($prod->quantity_multiplier ?: 1));
            $base = round(((float) $prod->negotiated_price) * $mult, 2);

            if ($base <= 0) {
                $itemsSum = 0.0;
                foreach ($prod->items as $it) {
                    if ($it->is_selected && (float) $it->unit_value > 0) {
                        $qty = (float) $it->quantity > 0 ? (float) $it->quantity : 1.0;
                        $itemsSum += ((float) $it->unit_value) * $qty;
                    }
                }
                $base = round($itemsSum * $mult, 2);
            }

            $prodModDelta = 0.0;
            foreach ($prod->modifiers as $mod) {
                if (! $mod->is_applied) {
                    continue;
                }
                $val = (float) $mod->value;
                $prodModDelta += match ($mod->modifier_type) {
                    'percent_add' => round($base * ($val / 100), 2),
                    'percent_discount' => -round($base * ($val / 100), 2),
                    'fixed_add' => round($val, 2),
                    'fixed_discount' => -round($val, 2),
                    default => 0.0,
                };
            }

            $gross += $base;
            $modDeltaTotal += $prodModDelta;
        }

        $subtotal = max(0.0, round($gross + $modDeltaTotal, 2));
        $discPct = max(0.0, min(100.0, (float) $this->discount_percent));
        $net = round($subtotal * (1 - ($discPct / 100)), 2);

        $this->gross_total = round($gross, 2);
        $this->modifiers_total = round($modDeltaTotal, 2);
        $this->net_total = $net;
        $this->saveQuietly();
    }
}