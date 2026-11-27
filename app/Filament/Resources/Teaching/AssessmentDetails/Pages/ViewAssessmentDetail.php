<?php

namespace App\Filament\Resources\Teaching\AssessmentDetails\Pages;

use App\Filament\Resources\Teaching\AssessmentDetails\AssessmentDetailResource;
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
