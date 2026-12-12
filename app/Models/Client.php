<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    protected $fillable = [
        'code',
        'person_type',
        'document',
        'birth_date',
        'name',
        'trade_name',
        'logo_path',
        'state_registration',
        'municipal_registration',
        'contact_name',
        'email',
        'email_nf',
        'email_billing',
        'phone',
        'zip_code',
        'address',
        'city',
        'state',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'code' => 'integer',
            'birth_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $client): void {
            if (blank($client->code)) {
                $client->code = ((int) self::max('code')) + 1;
            }
        });
    }

    public function insertionOrders(): HasMany
    {
        return $this->hasMany(InsertionOrder::class);
    }
}
