<?php

namespace App\Filament\Resources\Teaching\AssessmentDetails\Pages;

use App\Filament\Resources\Teaching\AssessmentDetails\AssessmentDetailResource;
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
