<?php

namespace App\Filament\Admin\Resources\ExecutiveTargets\Pages;

use App\Filament\Admin\Resources\ExecutiveTargets\ExecutiveTargetResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListExecutiveTargets extends ListRecords
{
    protected static string $resource = ExecutiveTargetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
