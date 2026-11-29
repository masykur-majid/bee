<?php

namespace App\Filament\Resources\Teaching\AssessmentSubmissions\Pages;

use App\Filament\Resources\Teaching\AssessmentSubmissions\AssessmentSubmissionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAssessmentSubmission extends EditRecord
{
    protected static string $resource = AssessmentSubmissionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
