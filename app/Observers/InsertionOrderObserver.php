<?php

namespace App\Observers;

use App\Models\InsertionOrder;
use App\Models\MailSetting;
use App\Services\PiNotificationService;
use Illuminate\Support\Facades\Log;
use Throwable;

class InsertionOrderObserver
{
    public function created(InsertionOrder $order): void
    {
        if (($order->origin ?? 'internal') === 'external') {
            if (filled($order->external_document_path) and ! in_array($order->status, ['draft', 'cancelled'], true)) {
                $this->dispatchSafely($order);
            }

            return;
        }

        if ($order->status === 'approved') {
            $this->dispatchSafely($order);
        }
    }

    public function updated(InsertionOrder $order): void
    {
        if (filled($order->notification_sent_at)) {
            return;
        }

        if (($order->origin ?? 'internal') === 'external') {
            $activeStatus = in_array($order->status, ['pending', 'approved', 'invoiced'], true);
            $hasFile = filled($order->external_document_path);
            $triggerChanged = $order->wasChanged('status') or $order->wasChanged('external_document_path');

            if ($activeStatus and $hasFile and $triggerChanged) {
                $this->dispatchSafely($order);
            }

            return;
        }

        if ($order->wasChanged('status') and $order->status === 'approved') {
            $this->dispatchSafely($order);
        }
    }

    private function dispatchSafely(InsertionOrder $order): void
    {
        if (! MailSetting::isAutoSendEnabled()) {
            return;
        }

        try {
            $res = app(PiNotificationService::class)->send($order);
            if (! ($res['sent'] ?? false)) {
                Log::warning('E-mail automatico da PI ' . $order->pi_number . ' nao enviado: ' . ($res['reason'] ?? 'motivo desconhecido'));
            }
        } catch (Throwable $e) {
            Log::error('Falha ao enviar e-mail automatico da PI ' . $order->pi_number . ': ' . $e->getMessage());
        }
    }
}
