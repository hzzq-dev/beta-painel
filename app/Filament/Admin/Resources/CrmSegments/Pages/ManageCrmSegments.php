<?php

namespace App\Filament\Admin\Resources\CrmSegments\Pages;

use App\Filament\Admin\Resources\CrmSegments\CrmSegmentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageCrmSegments extends ManageRecords
{
    protected static string $resource = CrmSegmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Novo'),
        ];
    }
}