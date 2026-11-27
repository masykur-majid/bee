<?php

namespace App\Filament\Resources\Teaching\TaskTypes\Pages;

use App\Filament\Resources\Teaching\TaskTypes\TaskTypeResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewTaskType extends ViewRecord
{
    protected static string $resource = TaskTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
