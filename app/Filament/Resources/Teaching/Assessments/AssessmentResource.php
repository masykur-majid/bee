<?php

namespace App\Filament\Resources\Teaching\Assessments;

use App\Filament\Resources\Teaching\Assessments\Pages\CreateAssessment;
use App\Filament\Resources\Teaching\Assessments\Pages\EditAssessment;
use App\Filament\Resources\Teaching\Assessments\Pages\GradeByQuestion;
use App\Filament\Resources\Teaching\Assessments\Pages\GradeByStudent;
use App\Filament\Resources\Teaching\Assessments\Pages\GradeStudentSubmission;
use App\Filament\Resources\Teaching\Assessments\Pages\ListAssessments;
use App\Filament\Resources\Teaching\Assessments\Pages\ManageAssessmentItem;
use App\Filament\Resources\Teaching\Assessments\Pages\StudentAssessmentPage;
use App\Filament\Resources\Teaching\Assessments\Pages\TakeAssessment;
use App\Filament\Resources\Teaching\Assessments\Pages\ViewAssessment;
use App\Filament\Resources\Teaching\Assessments\Pages\ViewStudentSubmissions;
use App\Filament\Resources\Teaching\Assessments\RelationManagers\CompletionsRelationManager;
use App\Filament\Resources\Teaching\Assessments\RelationManagers\QuestionsRelationManager;
use App\Filament\Resources\Teaching\Assessments\RelationManagers\SectionsRelationManager;
use App\Filament\Resources\Teaching\Assessments\RelationManagers\SubmissionsRelationManager;
use App\Filament\Resources\Teaching\Assessments\Schemas\AssessmentForm;
use App\Filament\Resources\Teaching\Assessments\Schemas\AssessmentInfolist;
use App\Filament\Resources\Teaching\Assessments\Tables\AssessmentsTable;
use App\Models\Assessment;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class AssessmentResource extends Resource
{
    
    protected static ?string $model = Assessment::class;

    // Label tunggal (contoh: tombol "Buat Pengguna", judul "Edit Pengguna")
    protected static ?string $modelLabel = 'Assessment Management';

    // Label jamak (contoh: judul halaman List "Pengguna", breadcrumb)
    protected static ?string $pluralModelLabel = 'Assessment Management';

    // Label khusus di menu sidebar (opsional, jika tidak diisi akan mengikuti $pluralModelLabel)
    protected static ?string $navigationLabel = 'Assessment Management';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ClipboardDocumentList;

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        $user = Auth::user();

        // Sesuaikan pengecekan role admin di proyekmu:
        $isAdmin = $user?->hasRole('super_admin') ?? ($user?->role === 'super_admin');

        return $isAdmin ? 'Teaching' : null;
    }

    public static function form(Schema $schema): Schema
    {
        return AssessmentForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return AssessmentInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AssessmentsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            CompletionsRelationManager::class,
            SubmissionsRelationManager::class,
            QuestionsRelationManager::class,
            // SectionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAssessments::route('/'),
            'create' => CreateAssessment::route('/create'),
            'view' => ViewAssessment::route('/{record}'),
            'edit' => EditAssessment::route('/{record}/edit'),
            'grade' => GradeStudentSubmission::route('/{record}/grade/{student}'),
            'grade-by-question' => GradeByQuestion::route('/{record}/grade'),
            'grade-by-student'  => GradeByStudent::route('/{record}/grade-students'),
            'student-submissions' => ViewStudentSubmissions::route('/{record}/students/{user}/submissions'),
            
        ];
    }

    public static function canView(Model $record): bool
    {
        return Auth::user()?->hasRole(['admin', 'super_admin']) ?? false;
    }
}
