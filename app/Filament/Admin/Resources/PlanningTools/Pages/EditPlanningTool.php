<?php

namespace App\Filament\Admin\Resources\PlanningTools\Pages;

use App\Filament\Admin\Resources\PlanningTools\PlanningToolResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPlanningTool extends EditRecord
{
    protected static string $resource = PlanningToolResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
