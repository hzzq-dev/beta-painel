<?php

namespace App\Filament\Admin\Resources\InsertionOrders\Pages;

use App\Filament\Admin\Resources\InsertionOrders\InsertionOrderResource;
use App\Models\InsertionOrder;
use Filament\Resources\Pages\CreateRecord;

class CreateInsertionOrder extends CreateRecord
{
    protected static string $resource = InsertionOrderResource::class;

    protected function afterFill(): void
    {
        if (request()->query('origin') !== 'external') {
            return;
        }

        $this->form->fill(array_merge($this->data ?? [], [
            'origin' => 'external',
            'manual_number' => true,
            'billing_type' => 'agency',
            'status' => 'pending',
            'reference_month' => (int) now()->month,
            'reference_year' => (int) now()->year,
            'issue_date' => now()->toDateString(),
            'discount_percent' => 20,
            'agency_commission_percent' => 20,
            'agency_commission_value' => 0,
            'gross_total' => 0,
            'net_total' => 0,
        ]));
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $origin =$data['origin'] ?? 'internal';
        $data['origin'] =$origin;
        $data['campaign_name'] = (string) ($data['campaign_name'] ?? '');
        $data['gross_total'] = (float) ($data['gross_total'] ?? 0);
        $data['discount_percent'] = (float) ($data['discount_percent'] ?? 0);
        $data['agency_commission_percent'] = (float) ($data['agency_commission_percent'] ?? 0);
        $data['agency_commission_value'] = (float) ($data['agency_commission_value'] ?? 0);
        $data['net_total'] = (float) ($data['net_total'] ?? 0);

        if ($origin === 'external') {$data['manual_number'] = true;
            if (empty($data['sequential_number'])) {$data['sequential_number'] = 0;
            }
        } elseif (empty($data['sequential_number'])) {$data['sequential_number'] = ((int) InsertionOrder::withTrashed()->max('sequential_number')) + 1;
        }

        return $data;
    }
}
