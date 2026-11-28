<?php

namespace App\Filament\Resources\BeeTheWord\BeeParticipants\Pages;

use App\Filament\Resources\BeeTheWord\BeeParticipants\BeeParticipantResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewBeeParticipant extends ViewRecord
{
    protected static string $resource = BeeParticipantResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
