<?php

namespace App\Filament\Resources\AssessmentDetails\Pages;

use App\Filament\Resources\AssessmentDetails\AssessmentDetailResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewAssessmentDetail extends ViewRecord
{
    protected static string $resource = AssessmentDetailResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
