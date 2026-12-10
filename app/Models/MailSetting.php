<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Throwable;

class MailSetting extends Model
{
    protected $fillable = [
        'is_active',
        'auto_send_enabled',
        'mailer',
        'host',
        'port',
        'scheme',
        'username',
        'password',
        'from_address',
        'from_name',
        'notification_emails',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'auto_send_enabled' => 'boolean',
            'port' => 'integer',
        ];
    }

    public static function current(): ?self
    {
        try {
            if (! Schema::hasTable('mail_settings')) {
                return null;
            }

            return self::query()->first();
        } catch (Throwable) {
            return null;
        }
    }

    public static function isAutoSendEnabled(): bool
    {
        $setting = self::current();
        if (! $setting) {
            return true;
        }

        return (bool) $setting->auto_send_enabled;
    }

    public function getDecryptedPassword(): ?string
    {
        if (blank($this->password)) {
            return null;
        }

        try {
            return Crypt::decryptString((string) $this->password);
        } catch (Throwable) {
            return (string) $this->password;
        }
    }

    public static function applyRuntimeConfig(): void
    {
        $setting = self::current();
        if (! $setting) {
            return;
        }

        if (filled($setting->notification_emails)) {
            config(['pi_notifications.to' => (string) $setting->notification_emails]);
        }

        if (! $setting->is_active) {
            return;
        }

        $mailer = trim((string) ($setting->mailer ?: 'smtp'));
        $scheme = trim((string) ($setting->scheme ?? ''));
        if ($scheme === '' or $scheme === 'none') {
            $scheme = null;
        }

        config([
            'mail.default' => $mailer,
            'mail.mailers.smtp.url' => null,
            'mail.mailers.smtp.host' => $setting->host ?: config('mail.mailers.smtp.host'),
            'mail.mailers.smtp.port' => (int) ($setting->port ?: 465),
            'mail.mailers.smtp.scheme' => $scheme,
            'mail.mailers.smtp.username' => $setting->username,
            'mail.mailers.smtp.timeout' => 15,
            'mail.from.address' => $setting->from_address ?: config('mail.from.address'),
            'mail.from.name' => $setting->from_name ?: config('mail.from.name'),
        ]);

        $plainPassword = $setting->getDecryptedPassword();
        if ($plainPassword !== null and $plainPassword !== '') {
            config(['mail.mailers.smtp.password' => $plainPassword]);
        }

        try {
            Mail::purge('smtp');
            if ($mailer !== 'smtp') {
                Mail::purge($mailer);
            }
        } catch (Throwable) {
            // Ignora caso o mailer ainda nao tenha sido instanciado
        }
    }
}
