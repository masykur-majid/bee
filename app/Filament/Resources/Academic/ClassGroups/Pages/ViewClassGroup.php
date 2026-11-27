<?php

namespace App\Filament\Resources\Academic\ClassGroups\Pages;

use App\Filament\Resources\Academic\ClassGroups\ClassGroupResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewClassGroup extends ViewRecord
{
    protected static string $resource = ClassGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
