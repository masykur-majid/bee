<?php

namespace App\Filament\Resources\Teaching\Assessments\Resources\AssessmentQuestions;

use App\Filament\Resources\Teaching\Assessments\AssessmentResource;
use App\Filament\Resources\Teaching\Assessments\Resources\AssessmentQuestions\Pages\CreateAssessmentQuestion;
use App\Filament\Resources\Teaching\Assessments\Resources\AssessmentQuestions\Pages\EditAssessmentQuestion;
use App\Filament\Resources\Teaching\Assessments\Resources\AssessmentQuestions\Schemas\AssessmentQuestionForm;
use App\Filament\Resources\Teaching\Assessments\Resources\AssessmentQuestions\Tables\AssessmentQuestionsTable;
use App\Models\AssessmentQuestion;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Override;

class AssessmentQuestionResource extends Resource
{
    protected static ?string $model = AssessmentQuestion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $parentResource = AssessmentResource::class;

    #[Override]
    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return AssessmentQuestionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AssessmentQuestionsTable::configure($table);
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
            'create' => CreateAssessmentQuestion::route('/create'),
            'edit' => EditAssessmentQuestion::route('/{record}/edit'),
        ];
    }
}
