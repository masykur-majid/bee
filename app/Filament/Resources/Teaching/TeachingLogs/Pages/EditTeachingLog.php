<?php

namespace App\Filament\Resources\Teaching\TeachingLogs\Pages;

use App\Filament\Resources\Teaching\TeachingLogs\TeachingLogResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditTeachingLog extends EditRecord
{
    protected static string $resource = TeachingLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        $this->getRecord()->saveAttendances($this->data['attendances'] ?? []);
    }
}
