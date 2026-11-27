<?php

namespace App\Filament\Resources\Teaching\TaskTypes\Pages;

use App\Filament\Resources\Teaching\TaskTypes\TaskTypeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTaskTypes extends ListRecords
{
    protected static string $resource = TaskTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
