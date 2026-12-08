<?php

namespace App\Filament\Resources\Teaching\Assessments\Pages;

use App\Filament\Resources\Teaching\Assessments\AssessmentResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class ViewAssessment extends ViewRecord
{
    protected static string $resource = AssessmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->label('Edit Assessmen')
                ->icon(Heroicon::PencilSquare)
                ->color(Color::Amber),
        ];
    }

    public static function canAccess(array $parameters = []): bool
    {
        return Auth::user()?->hasRole(['admin', 'super_admin']) ?? false;
    }

}
