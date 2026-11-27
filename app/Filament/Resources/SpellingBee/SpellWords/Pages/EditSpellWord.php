<?php

namespace App\Filament\Resources\SpellingBee\SpellWords\Pages;

use App\Filament\Resources\SpellingBee\SpellWords\SpellWordResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditSpellWord extends EditRecord
{
    protected static string $resource = SpellWordResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
