<?php

namespace App\Filament\Admin\Resources\PlanPautaStatuses\Pages;

use App\Filament\Admin\Resources\PlanPautaStatuses\PlanPautaStatusResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePlanPautaStatus extends CreateRecord
{
    protected static string $resource = PlanPautaStatusResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
