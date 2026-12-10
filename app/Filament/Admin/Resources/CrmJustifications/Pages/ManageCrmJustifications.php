<?php

namespace App\Filament\Admin\Resources\CrmJustifications\Pages;

use App\Filament\Admin\Resources\CrmJustifications\CrmJustificationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageCrmJustifications extends ManageRecords
{
    protected static string $resource = CrmJustificationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Novo'),
        ];
    }
}