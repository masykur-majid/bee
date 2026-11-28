<?php

namespace App\Filament\Resources\BeeTheWord\WordBenches\Pages;

use App\Filament\Imports\WordBenchImporter;
use App\Filament\Resources\BeeTheWord\WordBenches\WordBenchResource;
use Filament\Actions\CreateAction;
use Filament\Actions\ImportAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;

class ListWordBenches extends ListRecords
{
    protected static string $resource = WordBenchResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Add a Word')  
                ->icon(Heroicon::PlusCircle),
            ImportAction::make()
                ->label('Import Words')
                ->icon(Heroicon::ArrowDownTray)
                ->color(Color::Mauve)
                ->importer(WordBenchImporter::class)

        ];
    }
}
