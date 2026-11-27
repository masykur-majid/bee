<?php

namespace App\Filament\Resources\TeachingLogs\Pages;

use App\Filament\Resources\TeachingLogs\TeachingLogResource;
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
