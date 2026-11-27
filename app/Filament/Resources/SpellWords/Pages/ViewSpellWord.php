<?php

namespace App\Filament\Resources\SpellWords\Pages;

use App\Filament\Resources\SpellWords\SpellWordResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewSpellWord extends ViewRecord
{
    protected static string $resource = SpellWordResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
