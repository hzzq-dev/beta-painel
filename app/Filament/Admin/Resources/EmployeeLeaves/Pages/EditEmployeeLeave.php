<?php

namespace App\Filament\Admin\Resources\EmployeeLeaves\Pages;

use App\Filament\Admin\Resources\EmployeeLeaves\EmployeeLeaveResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditEmployeeLeave extends EditRecord
{
    protected static string $resource = EmployeeLeaveResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
