<?php

namespace App\Filament\Resources\Teaching\TeachingLogs\Pages;

use App\Filament\Resources\Teaching\TeachingLogs\TeachingLogResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTeachingLogs extends ListRecords
{
    protected static string $resource = TeachingLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
