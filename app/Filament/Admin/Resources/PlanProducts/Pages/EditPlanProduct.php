<?php

namespace App\Filament\Admin\Resources\PlanProducts\Pages;

use App\Filament\Admin\Resources\PlanProducts\PlanProductResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPlanProduct extends EditRecord
{
    protected static string $resource = PlanProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->label('Excluir'),
        ];
    }
}