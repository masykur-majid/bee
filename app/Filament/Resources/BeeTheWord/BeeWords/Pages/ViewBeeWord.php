<?php

namespace App\Filament\Resources\BeeTheWord\BeeWords\Pages;

use App\Filament\Resources\BeeTheWord\BeeWords\BeeWordResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewBeeWord extends ViewRecord
{
    protected static string $resource = BeeWordResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
