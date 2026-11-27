<?php

namespace App\Filament\Resources\Teaching\TeachingLogs\Pages;

use App\Filament\Resources\Teaching\TeachingLogs\TeachingLogResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewTeachingLog extends ViewRecord
{
    protected static string $resource = TeachingLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
