<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Throwable;

class GamSetting extends Model
{
    protected $fillable = [
        'is_active',
        'network_code',
        'network_name',
        'service_account_email',
        'service_account_json',
        'default_timezone',
        'last_tested_at',
        'last_test_status',
        'last_test_message',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_tested_at' => 'datetime',
        ];
    }

    public static function current(): ?self
    {
        try {
            return static::query()->latest('id')->first();
        } catch (Throwable) {
            return null;
        }
    }

    public function decryptedCredentials(): ?array
    {
        if (blank($this->service_account_json)) {
            return null;
        }

        try {
            $raw = Crypt::decryptString((string) $this->service_account_json);
            $decoded = json_decode($raw, true);

            return is_array($decoded) ? $decoded : null;
        } catch (Throwable) {
            return null;
        }
    }

    public function hasCredentials(): bool
    {
        $creds = $this->decryptedCredentials();

        return is_array($creds)
            && filled($creds['client_email'] ?? null)
            && filled($creds['private_key'] ?? null);
    }
}
