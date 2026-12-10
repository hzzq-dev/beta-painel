<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CrmActivity extends Model
{
    protected $fillable = [
        'user_id',
        'client_id',
        'insertion_order_id',
        'activity_date',
        'activity_time',
        'crm_contact_type_id',
        'advertiser_name',
        'address',
        'address_number',
        'address_complement',
        'phone',
        'mobile',
        'contact_name',
        'email',
        'crm_segment_id',
        'client_on_air',
        'development',
        'crm_situation_id',
        'followup_days',
        'followup_date',
        'followup_completed_at',
        'deal_vehicle_ids',
        'deal_value',
        'deal_start_date',
        'deal_end_type',
        'deal_end_date',
    ];

    protected $casts = [
        'activity_date' => 'date',
        'client_on_air' => 'boolean',
        'followup_days' => 'integer',
        'followup_date' => 'date',
        'followup_completed_at' => 'datetime',
        'deal_vehicle_ids' => 'array',
        'deal_value' => 'decimal:2',
        'deal_start_date' => 'date',
        'deal_end_date' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function insertionOrder(): BelongsTo
    {
        return $this->belongsTo(InsertionOrder::class);
    }

    public function contactType(): BelongsTo
    {
        return $this->belongsTo(CrmContactType::class, 'crm_contact_type_id');
    }

    public function segment(): BelongsTo
    {
        return $this->belongsTo(CrmSegment::class, 'crm_segment_id');
    }

    public function situation(): BelongsTo
    {
        return $this->belongsTo(CrmSituation::class, 'crm_situation_id');
    }
}