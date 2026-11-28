<?php

namespace App\Filament\Resources\BeeTheWord\BeeParticipants\Pages;

use App\Filament\Resources\BeeTheWord\BeeParticipants\BeeParticipantResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBeeParticipants extends ListRecords
{
    protected static string $resource = BeeParticipantResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
