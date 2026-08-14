<?php

namespace App\Filament\Resources\TaskTypes\Pages;

use App\Filament\Resources\TaskTypes\TaskTypeResource;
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
