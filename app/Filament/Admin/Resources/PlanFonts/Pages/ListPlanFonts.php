<?php

namespace App\Filament\Admin\Resources\PlanFonts\Pages;

use App\Filament\Admin\Resources\PlanFonts\PlanFontResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPlanFonts extends ListRecords
{
    protected static string $resource = PlanFontResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Nova Fonte'),
        ];
    }
}