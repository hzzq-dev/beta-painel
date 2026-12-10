<?php

namespace App\Filament\Admin\Resources\CrmSituations\Pages;

use App\Filament\Admin\Resources\CrmSituations\CrmSituationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageCrmSituations extends ManageRecords
{
    protected static string $resource = CrmSituationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Nova Situação'),
        ];
    }
}