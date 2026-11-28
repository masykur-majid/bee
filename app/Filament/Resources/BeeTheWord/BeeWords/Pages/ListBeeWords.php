<?php

namespace App\Filament\Resources\BeeTheWord\BeeWords\Pages;

use App\Filament\Resources\BeeTheWord\BeeWords\BeeWordResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBeeWords extends ListRecords
{
    protected static string $resource = BeeWordResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
