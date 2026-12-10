<?php

namespace App\Filament\Admin\Resources\CrmWorklogs\Pages;

use App\Filament\Admin\Resources\CrmWorklogs\CrmWorklogResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageCrmWorklogs extends ManageRecords
{
    protected static string $resource = CrmWorklogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Novo Registro'),
        ];
    }
}