<?php

namespace App\Filament\Admin\Resources\CrmActivities\Pages;

use App\Filament\Admin\Resources\CrmActivities\CrmActivityResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCrmActivity extends CreateRecord
{
    protected static string $resource = CrmActivityResource::class;
}