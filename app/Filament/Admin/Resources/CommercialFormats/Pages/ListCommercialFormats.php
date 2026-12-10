<?php

namespace App\Filament\Admin\Resources\CommercialFormats\Pages;

use App\Filament\Admin\Resources\CommercialFormats\CommercialFormatResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCommercialFormats extends ListRecords
{
    protected static string $resource = CommercialFormatResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
