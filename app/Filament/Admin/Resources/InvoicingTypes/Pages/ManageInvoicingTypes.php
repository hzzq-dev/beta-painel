<?php

namespace App\Filament\Admin\Resources\InvoicingTypes\Pages;

use App\Filament\Admin\Resources\InvoicingTypes\InvoicingTypeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageInvoicingTypes extends ManageRecords
{
    protected static string $resource = InvoicingTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Novo Tipo'),
        ];
    }
}