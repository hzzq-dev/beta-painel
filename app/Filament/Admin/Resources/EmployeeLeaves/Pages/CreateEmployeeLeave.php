<?php

namespace App\Filament\Admin\Resources\EmployeeLeaves\Pages;

use App\Filament\Admin\Resources\EmployeeLeaves\EmployeeLeaveResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEmployeeLeave extends CreateRecord
{
    protected static string $resource = EmployeeLeaveResource::class;
}
