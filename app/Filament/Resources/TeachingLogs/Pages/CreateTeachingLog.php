<?php

namespace App\Filament\Resources\TeachingLogs\Pages;

use App\Filament\Resources\TeachingLogs\TeachingLogResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTeachingLog extends CreateRecord
{
    protected static string $resource = TeachingLogResource::class;

     protected function afterCreate(): void
    {
        $this->getRecord()->saveAttendances($this->data['attendances'] ?? []);
    }
}
