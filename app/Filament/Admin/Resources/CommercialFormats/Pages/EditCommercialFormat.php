<?php

namespace App\Filament\Admin\Resources\CommercialFormats\Pages;

use App\Filament\Admin\Resources\CommercialFormats\CommercialFormatResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCommercialFormat extends EditRecord
{
    protected static string $resource = CommercialFormatResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
