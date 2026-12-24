<?php

namespace App\Filament\Admin\Resources\PlanPautaCategories\Pages;

use App\Filament\Admin\Resources\PlanPautaCategories\PlanPautaCategoryResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPlanPautaCategory extends EditRecord
{
    protected static string $resource = PlanPautaCategoryResource::class;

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
