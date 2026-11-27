<?php

namespace App\Filament\Resources\SpellWords\Pages;

use App\Filament\Resources\SpellWords\SpellWordResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSpellWords extends ListRecords
{
    protected static string $resource = SpellWordResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
