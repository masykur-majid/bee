<?php

namespace App\Filament\Resources\Teaching\AssessmentSubmissions\Pages;

use App\Filament\Resources\Teaching\AssessmentSubmissions\AssessmentSubmissionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAssessmentSubmissions extends ListRecords
{
    protected static string $resource = AssessmentSubmissionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
