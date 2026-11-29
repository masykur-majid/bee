<?php

namespace App\Filament\Resources\Teaching\AssessmentSubmissions;

use App\Filament\Resources\Teaching\AssessmentSubmissions\Pages\CreateAssessmentSubmission;
use App\Filament\Resources\Teaching\AssessmentSubmissions\Pages\EditAssessmentSubmission;
use App\Filament\Resources\Teaching\AssessmentSubmissions\Pages\ListAssessmentSubmissions;
use App\Filament\Resources\Teaching\AssessmentSubmissions\Schemas\AssessmentSubmissionForm;
use App\Filament\Resources\Teaching\AssessmentSubmissions\Tables\AssessmentSubmissionsTable;
use App\Models\AssessmentSubmission;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class AssessmentSubmissionResource extends Resource
{
    protected static ?string $model = AssessmentSubmission::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Teaching';

    public static function form(Schema $schema): Schema
    {
        return AssessmentSubmissionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AssessmentSubmissionsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAssessmentSubmissions::route('/'),
            'create' => CreateAssessmentSubmission::route('/create'),
            'edit' => EditAssessmentSubmission::route('/{record}/edit'),
            
        ];
    }
}
