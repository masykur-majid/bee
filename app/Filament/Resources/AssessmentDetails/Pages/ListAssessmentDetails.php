<?php

namespace App\Filament\Resources\AssessmentDetails\Pages;

use App\Filament\Resources\AssessmentDetails\AssessmentDetailResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAssessmentDetails extends ListRecords
{
    protected static string $resource = AssessmentDetailResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
