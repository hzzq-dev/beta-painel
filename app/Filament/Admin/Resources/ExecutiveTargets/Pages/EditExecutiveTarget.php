<?php

namespace App\Filament\Admin\Resources\ExecutiveTargets\Pages;

use App\Filament\Admin\Resources\ExecutiveTargets\ExecutiveTargetResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditExecutiveTarget extends EditRecord
{
    protected static string $resource = ExecutiveTargetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
