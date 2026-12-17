<?php

namespace App\Filament\Admin\Resources\AccessProfiles\Pages;

use App\Filament\Admin\Resources\AccessProfiles\AccessProfileResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAccessProfile extends EditRecord
{
    protected static string $resource = AccessProfileResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->visible(fn (): bool => ! $this->record->is_system && $this->record->slug !== 'super_admin'),
        ];
    }
}
