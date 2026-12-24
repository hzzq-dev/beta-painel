<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class OpecGamReport extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'title',
        'insertion_order_id',
        'vehicle_id',
        'pi_number',
        'client_name',
        'agency_name',
        'campaign_name',
        'gam_order_id',
        'gam_order_name',
        'gam_advertiser_name',
        'start_date',
        'end_date',
        'contracted_impressions',
        'delivered_impressions',
        'total_clicks',
        'ctr',
        'viewable_impressions',
        'measurable_impressions',
        'viewability_rate',
        'delivery_percent',
        'source',
        'status',
        'share_token',
        'share_enabled',
        'share_views',
        'share_last_viewed_at',
        'daily_breakdown',
        'creative_breakdown',
        'ad_unit_breakdown',
        'device_breakdown',
        'screenshots',
        'raw_meta',
        'notes',
        'sent_to_emails',
        'sent_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'sent_at' => 'datetime',
            'share_enabled' => 'boolean',
            'share_views' => 'integer',
            'share_last_viewed_at' => 'datetime',
            'contracted_impressions' => 'integer',
            'delivered_impressions' => 'integer',
            'total_clicks' => 'integer',
            'viewable_impressions' => 'integer',
            'measurable_impressions' => 'integer',
            'ctr' => 'decimal:4',
            'viewability_rate' => 'decimal:4',
            'delivery_percent' => 'decimal:2',
            'daily_breakdown' => 'array',
            'creative_breakdown' => 'array',
            'ad_unit_breakdown' => 'array',
            'device_breakdown' => 'array',
            'screenshots' => 'array',
            'raw_meta' => 'array',
        ];
    }

    public function insertionOrder(): BelongsTo
    {
        return $this->belongsTo(InsertionOrder::class, 'insertion_order_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
