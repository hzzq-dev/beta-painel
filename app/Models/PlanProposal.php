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
        'client_logo_path',
        'agency_id',
        'agency_name',
        'executive_id',
        'created_by',
        'title',
        'cover_title',
        'cover_subtitle',
        'campaign_name',
        'period_label',
        'start_date',
        'end_date',
        'valid_until',
        'billing_type',
        'discount_percent',
        'show_prices_on_product_slides',
        'payment_terms',
        'objective_briefing',
        'general_observations',
        'custom_slides',
        'gross_total',
        'modifiers_total',
        'net_total',
        'status',
        'planning_review_status',
        'sent_to_planning_at',
        'reviewed_by',
        'reviewed_at',
        'executive_request_notes',
        'planning_feedback_notes',
        'revised_pptx_path',
        'revised_pptx_original_name',
        'revised_pptx_uploaded_at',
        'pptx_downloaded_count',
        'last_pptx_downloaded_at',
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
            'show_prices_on_product_slides' => 'boolean',
            'custom_slides' => 'array',
            'gross_total' => 'decimal:2',
            'modifiers_total' => 'decimal:2',
            'net_total' => 'decimal:2',
            'sent_to_planning_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'revised_pptx_uploaded_at' => 'datetime',
            'pptx_downloaded_count' => 'integer',
            'last_pptx_downloaded_at' => 'datetime',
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

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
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

    public static function planningReviewStatusOptions(): array
    {
        return [
            'direct' => 'Direto (Sem Planejamento)',
            'pending_review' => 'Esperando Aprovação',
            'approved_by_planning' => 'Aprovada pelo Planejamento',
            'returned_to_executive' => 'Devolvida com Observações',
        ];
    }

    public function hasRevisedPptx(): bool
    {
        return filled($this->revised_pptx_path)
            && is_file(storage_path('app/public/' . ltrim((string) $this->revised_pptx_path, '/')));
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