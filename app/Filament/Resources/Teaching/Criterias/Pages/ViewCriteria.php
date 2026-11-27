<?php

namespace App\Filament\Resources\Teaching\Criterias\Pages;

use App\Filament\Resources\Teaching\Criterias\CriteriaResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewCriteria extends ViewRecord
{
    protected static string $resource = CriteriaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
