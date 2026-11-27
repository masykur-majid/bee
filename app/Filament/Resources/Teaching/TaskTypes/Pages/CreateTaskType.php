<?php

namespace App\Filament\Resources\Teaching\TaskTypes\Pages;

use App\Filament\Resources\Teaching\TaskTypes\TaskTypeResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTaskType extends CreateRecord
{
    protected static string $resource = TaskTypeResource::class;
}
