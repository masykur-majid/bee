<?php

namespace App\Filament\Resources\Teaching\Assessments\Resources\AssessmentQuestions\Pages;

use App\Filament\Resources\Teaching\Assessments\Pages\EditAssessment;
use App\Filament\Resources\Teaching\Assessments\Resources\AssessmentQuestions\AssessmentQuestionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Enums\Alignment;
use Override;

class EditAssessmentQuestion extends EditRecord
{
    protected static string $resource = AssessmentQuestionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    #[Override]
    protected function getRedirectUrl(): ?string
    {
        return EditAssessment::getUrl(['record' => $this->getParentRecord()]);
    }

    #[Override]
    public function getFormActionsAlignment(): string|Alignment
    {
        return Alignment::End;
    }
}
