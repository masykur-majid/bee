<?php

namespace App\Filament\Resources\AssessmentDetails\Pages;

use App\Filament\Resources\AssessmentDetails\AssessmentDetailResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditAssessmentDetail extends EditRecord
{
    protected static string $resource = AssessmentDetailResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
