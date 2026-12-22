<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PlanAllocation extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'sequential_number',
        'reference_year',
        'title',
        'campaign_name',
        'pi_numbers',
        'client_id',
        'client_name',
        'agency_id',
        'agency_name',
        'executive_id',
        'created_by',
        'plan_proposal_id',
        'pricing_plan_id',
        'billing_type',
        'period_label',
        'start_date',
        'end_date',
        'payment_terms',
        'memo_from',
        'memo_from_role',
        'memo_to',
        'periods',
        'plan_description',
        'notes',
        'allocation_mode',
        'table_gross_total',
        'gross_total',
        'discount_percent',
        'discount_value',
        'agency_commission_percent',
        'agency_commission_value',
        'deduct_agency_commission',
        'extra_deduction_value',
        'extra_deduction_label',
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
            'periods' => 'array',
            'table_gross_total' => 'decimal:2',
            'gross_total' => 'decimal:2',
            'discount_percent' => 'decimal:4',
            'discount_value' => 'decimal:2',
            'agency_commission_percent' => 'decimal:4',
            'agency_commission_value' => 'decimal:2',
            'deduct_agency_commission' => 'boolean',
            'extra_deduction_value' => 'decimal:2',
            'net_total' => 'decimal:2',
            'approved_at' => 'datetime',
            'converted_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(PlanAllocationItem::class)->orderBy('period_index')->orderBy('sort_order')->orderBy('id');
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

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(PlanProposal::class, 'plan_proposal_id');
    }

    public function pricingPlan(): BelongsTo
    {
        return $this->belongsTo(PricingPlan::class, 'pricing_plan_id');
    }
}
