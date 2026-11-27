<?php

namespace App\Filament\Resources\Academic\Semesters\Pages;

use App\Filament\Resources\Academic\Semesters\SemesterResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewSemester extends ViewRecord
{
    protected static string $resource = SemesterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
