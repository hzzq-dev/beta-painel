<?php

namespace App\Filament\Admin\Resources\PlanPautaCategories\Pages;

use App\Filament\Admin\Resources\PlanPautaCategories\PlanPautaCategoryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPlanPautaCategories extends ListRecords
{
    protected static string $resource = PlanPautaCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Nova Categoria'),
        ];
    }
}
