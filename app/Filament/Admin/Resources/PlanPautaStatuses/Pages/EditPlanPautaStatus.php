<?php

namespace App\Filament\Admin\Resources\PlanPautaStatuses\Pages;

use App\Filament\Admin\Resources\PlanPautaStatuses\PlanPautaStatusResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPlanPautaStatus extends EditRecord
{
    protected static string $resource = PlanPautaStatusResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
