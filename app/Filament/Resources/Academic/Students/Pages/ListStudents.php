<?php

namespace App\Filament\Resources\Academic\Students\Pages;

use App\Filament\Imports\StudentImporter;
use App\Filament\Resources\Academic\Students\StudentResource;
use Filament\Actions\CreateAction;
use Filament\Actions\ImportAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;

class ListStudents extends ListRecords
{
    protected static string $resource = StudentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->icon(Heroicon::PlusCircle),
            ImportAction::make()
                ->importer(StudentImporter::class)
                ->color(Color::Rose)
                ->icon(Heroicon::ArrowDownTray)
        ];
    }
}
