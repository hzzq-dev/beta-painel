<?php

namespace App\Filament\Admin\Resources\PlanProducts\Pages;

use App\Filament\Admin\Resources\PlanProducts\PlanProductResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPlanProducts extends ListRecords
{
    protected static string $resource = PlanProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Novo Produto / Projeto'),
        ];
    }
}