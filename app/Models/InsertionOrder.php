<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class InsertionOrder extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'sequential_number',
        'manual_number',
        'pi_number',
        'origin',
        'external_document_path',
        'publication_link',
        'external_products',
        'external_digital_net',
        'notification_sent_at',
        'billing_type',
        'invoicing_type_id',
        'vehicle_id',
        'client_id',
        'agency_id',
        'executive_id',
        'campaign_name',
        'product_name',
        'reference_month',
        'reference_year',
        'issue_date',
        'start_date',
        'end_date',
        'due_date',
        'payment_terms',
        'media_seller',
        'client_contact',
        'gross_total',
        'discount_percent',
        'agency_commission_percent',
        'agency_commission_value',
        'net_total',
        'display_gross_only',
        'status',
        'material_notes',
        'notes',
        'vehicle_snapshot',
        'client_snapshot',
        'agency_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'sequential_number' => 'integer',
            'manual_number' => 'boolean',
            'issue_date' => 'date',
            'start_date' => 'date',
            'end_date' => 'date',
            'due_date' => 'date',
            'gross_total' => 'decimal:2',
            'discount_percent' => 'decimal:2',
            'agency_commission_percent' => 'decimal:2',
            'agency_commission_value' => 'decimal:2',
            'net_total' => 'decimal:2',
            'display_gross_only' => 'boolean',
            'external_digital_net' => 'decimal:2',
            'vehicle_snapshot' => 'array',
            'client_snapshot' => 'array',
            'agency_snapshot' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $order): void {
            if (blank($order->invoicing_type_id)) {
                $order->invoicing_type_id = InvoicingType::defaultId();
            }
            if (blank($order->issue_date)) {
                $order->issue_date = now()->toDateString();
            }
            if (blank($order->sequential_number)) {
                $order->sequential_number = self::nextSequentialNumber();
            }
            if (! $order->manual_number || blank($order->pi_number)) {
                $clientCode = $order->client_id ? ((int) Client::whereKey($order->client_id)->value('code')) : 0;
                $order->pi_number = self::buildPiNumber(
                    (int) $order->sequential_number,
                    $clientCode,
                    $order->issue_date
                );
            }
        });
    }

    public static function nextSequentialNumber(): int
    {
        $max = (int) self::withTrashed()->max('sequential_number');

        return $max > 0 ? $max + 1 : 1;
    }

    public static function buildPiNumber(int $sequential, int $clientCode, mixed $issueDate): string
    {
        $dateStr = '000000';
        if (filled($issueDate)) {
            $dateStr = Carbon::parse($issueDate)->format('dmy');
        }

        $base = $sequential . str_pad((string) max(0, $clientCode), 2, '0', STR_PAD_LEFT) . $dateStr;
        $candidate = $base;
        $suffix = 1;

        while (self::withTrashed()->where('pi_number', $candidate)->exists()) {
            $candidate = $base . '-' . $suffix;
            $suffix++;
        }

        return $candidate;
    }

    public function recalculateTotals(): void
    {
        $gross = (float) $this->items()->sum('total_price');
        $discountPct = (float) $this->discount_percent;
        $discountVal = round($gross * ($discountPct / 100), 2);
        $isAgency = $this->billing_type === 'agency';
        $net = round($gross - $discountVal, 2);

        $this->forceFill([
            'gross_total' => round($gross, 2),
            'agency_commission_percent' => $isAgency ? $discountPct : 0,
            'agency_commission_value' => $isAgency ? $discountVal : 0,
            'net_total' => $net,
        ])->saveQuietly();
    }

    public function invoicingType(): BelongsTo
    {
        return $this->belongsTo(InvoicingType::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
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

    public function items(): HasMany
    {
        return $this->hasMany(InsertionOrderItem::class)->orderBy('sort_order');
    }
}
