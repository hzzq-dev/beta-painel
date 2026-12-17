<?php

namespace App\Filament\Admin\Resources\AccessProfiles\Pages;

use App\Filament\Admin\Resources\AccessProfiles\AccessProfileResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAccessProfiles extends ListRecords
{
    protected static string $resource = AccessProfileResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Novo Perfil de Acesso'),
        ];
    }
}
