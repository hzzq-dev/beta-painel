<?php

namespace App\Filament\Admin\Resources\CrmContactTypes\Pages;

use App\Filament\Admin\Resources\CrmContactTypes\CrmContactTypeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageCrmContactTypes extends ManageRecords
{
    protected static string $resource = CrmContactTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Novo'),
        ];
    }
}