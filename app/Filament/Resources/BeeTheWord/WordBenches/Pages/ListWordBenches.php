<?php

namespace App\Filament\Resources\BeeTheWord\WordBenches\Pages;

use App\Filament\Resources\BeeTheWord\WordBenches\WordBenchResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListWordBenches extends ListRecords
{
    protected static string $resource = WordBenchResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
