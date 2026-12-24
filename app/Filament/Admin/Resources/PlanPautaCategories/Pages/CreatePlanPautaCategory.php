<?php

namespace App\Filament\Admin\Resources\PlanPautaCategories\Pages;

use App\Filament\Admin\Resources\PlanPautaCategories\PlanPautaCategoryResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePlanPautaCategory extends CreateRecord
{
    protected static string $resource = PlanPautaCategoryResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
