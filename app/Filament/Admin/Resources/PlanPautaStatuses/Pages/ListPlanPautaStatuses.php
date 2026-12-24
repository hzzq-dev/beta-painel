<?php

namespace App\Filament\Admin\Resources\PlanPautaStatuses\Pages;

use App\Filament\Admin\Resources\PlanPautaStatuses\PlanPautaStatusResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPlanPautaStatuses extends ListRecords
{
    protected static string $resource = PlanPautaStatusResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Novo Status'),
        ];
    }
}
