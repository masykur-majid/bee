<?php

namespace App\Filament\Resources\Teaching\AssessmentDetails\Pages;

use App\Filament\Resources\Teaching\AssessmentDetails\AssessmentDetailResource;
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
