<?php

namespace App\Filament\Resources\Teaching\Assessments\Resources\AssessmentQuestions\Pages;

use App\Filament\Resources\Teaching\Assessments\Pages\EditAssessment;
use App\Filament\Resources\Teaching\Assessments\Resources\AssessmentQuestions\AssessmentQuestionResource;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Enums\Alignment;
use Override;

class CreateAssessmentQuestion extends CreateRecord
{
    protected static string $resource = AssessmentQuestionResource::class;

    #[Override]
    protected function getRedirectUrl(): string
    {
        return EditAssessment::getUrl(['record' => $this->getParentRecord()]);
    }

    #[Override]
    public function getFormActionsAlignment(): string|Alignment
    {
        return Alignment::End;
    }

    #
    protected function preserveFormDataWhenCreatingAnother(array $data): array
    {
        return [
            'assessment_section_id' => $data['assessment_section_id'] ?? null,
            'type'                  => $data['type'] ?? 'multiple_choice',
            'max_score'             => $data['max_score'] ?? 10,
            'order_num'             => ((int) ($data['order_num'] ?? 0)) + 1,
        ];
    }
}
