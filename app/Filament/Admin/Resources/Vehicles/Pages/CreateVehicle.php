<?php

namespace App\Filament\Admin\Resources\Vehicles\Pages;

use App\Filament\Admin\Resources\Vehicles\VehicleResource;
use App\Models\Vehicle;
use Filament\Resources\Pages\CreateRecord;

class CreateVehicle extends CreateRecord
{
    protected static string $resource = VehicleResource::class;

    protected function afterFill(): void
    {
        $fromId = request()->query('from');
        if (! $fromId) {
            return;
        }

        $source = Vehicle::find($fromId);
        if (! $source) {
            return;
        }

        $this->form->fill(array_merge($this->data ?? [], [
            'name' => '',
            'sigla' => '',
            'slug' => '',
            'group_name' => $source->group_name,
            'media_type' => $source->media_type,
            'logo_mode' => $source->logo_mode ?: 'imagem',
            'is_active' => true,
            'company_name' => $source->company_name,
            'cnpj' => $source->cnpj,
            'address' => $source->address,
            'zip_code' => $source->zip_code,
            'city' => $source->city,
            'state' => $source->state,
            'phone' => $source->phone,
            'email' => $source->email,
        ]));
    }
}
