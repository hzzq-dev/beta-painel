<?php

namespace App\Filament\Admin\Resources\PlanFonts\Pages;

use App\Filament\Admin\Resources\PlanFonts\PlanFontResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPlanFont extends EditRecord
{
    protected static string $resource = PlanFontResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->label('Excluir'),
        ];
    }
}