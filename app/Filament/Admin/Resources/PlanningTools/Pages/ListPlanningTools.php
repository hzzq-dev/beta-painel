<?php

namespace App\Filament\Admin\Resources\PlanningTools\Pages;

use App\Filament\Admin\Resources\PlanningTools\PlanningToolResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPlanningTools extends ListRecords
{
    protected static string $resource = PlanningToolResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Nova Opção de Planejamento'),
        ];
    }
}
