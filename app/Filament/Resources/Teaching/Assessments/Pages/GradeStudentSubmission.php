<?php

namespace App\Filament\Resources\Teaching\Assessments\Pages;

use App\Filament\Resources\Teaching\Assessments\AssessmentResource;
use App\Filament\Resources\Teaching\Assessments\Widgets\StudentSubmissionTable;
use App\Models\Assessment;
use App\Models\AssessmentCompletion;
use App\Models\AssessmentQuestion;
use App\Models\AssessmentSubmission;
use App\Models\Student;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Collection;
use Override;

class GradeStudentSubmission extends Page implements HasSchemas, HasTable
{
    use InteractsWithRecord;
    use InteractsWithSchemas;
    use InteractsWithTable;

    protected static string $resource = AssessmentResource::class;

    protected string $view = 'filament.pages.grade-student-submission';

    public Student $student;

    public function mount(Assessment $record, Student $student): void
    {
        $this->record = $record;
        $this->student = $student->load('classGroup');
    }

    protected function getAssessment(): Assessment
    {
        /** @var Assessment $assessment */
        $assessment = $this->getRecord();

        return $assessment;
    }

    public function studentInfoInfolist(Schema $schema): Schema
    {
        $assessment = $this->getAssessment();

        $completion = AssessmentCompletion::where('assessment_id', $assessment->id)
            ->where('user_id', $this->student->user_id)
            ->first();

        return $schema
            ->components([
                Section::make('Student & Assessment Info')
                    ->columns(4)
                    ->schema([
                        TextEntry::make('student_name')
                            ->label('Student Name')
                            ->state($this->student->name)
                            ->weight('bold'),

                        TextEntry::make('class_group')
                            ->label('Class')
                            ->state($this->student->classGroup?->class_name ?? '-')
                            ->badge()
                            ->color('info'),

                        TextEntry::make('quiz_title')
                            ->label('Assessment')
                            ->state($assessment->title),

                        TextEntry::make('status')
                            ->label('Status')
                            ->state($completion?->status ?? 'Not Started')
                            ->badge(),
                    ]),
            ]);
    }

    #[Override]
    protected function getFooterWidgets(): array
    {
        return [
            StudentSubmissionTable::class,
        ];
    }
}
