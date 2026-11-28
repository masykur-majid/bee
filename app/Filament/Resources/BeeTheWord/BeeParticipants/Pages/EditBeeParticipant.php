<?php

namespace App\Filament\Resources\BeeTheWord\BeeParticipants\Pages;

use App\Filament\Resources\BeeTheWord\BeeParticipants\BeeParticipantResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditBeeParticipant extends EditRecord
{
    protected static string $resource = BeeParticipantResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
