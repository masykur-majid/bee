<?php

namespace App\Filament\Resources\Teaching\TeachingLogs\Pages;

use App\Filament\Resources\Teaching\TeachingLogs\TeachingLogResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTeachingLog extends CreateRecord
{
    protected static string $resource = TeachingLogResource::class;

     protected function afterCreate(): void
    {
        $this->getRecord()->saveAttendances($this->data['attendances'] ?? []);
    }
}
