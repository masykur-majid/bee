<?php

namespace App\Filament\Resources\Teaching\Assessments\RelationManagers;

use App\Enums\AssessmentStatus;
use App\Filament\Resources\Teaching\Assessments\AssessmentResource;
use App\Filament\Resources\Teaching\Assessments\Pages\ViewAssessment;
use App\Models\AssessmentCompletion;
use App\Models\AssessmentSubmission;
use App\Models\ClassGroup;
use App\Models\Student;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class CompletionsRelationManager extends RelationManager
{
    protected static string $relationship = 'completions';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $pageClass === ViewAssessment::class
            && (Auth::user()?->hasRole(['admin', 'super_admin']) ?? false);
    }

    public function table(Table $table): Table
    {
        $assessment = $this->getOwnerRecord();
        $classGroupId = $assessment->classGroups()->pluck('class_groups.id');

        $assessmentTakers = AssessmentCompletion::where('assessment_id', $assessment->id)->get()->keyBy('user_id');

        return $table
            ->query(
                Student::query()->whereIn('class_group_id', $classGroupId)->with(['classGroup'])
            )
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Siswa')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('classGroup.class_name')
                    ->label('Kelas')
                    ->badge()
                    ->color('info')
                    ->placeholder('-'),

                TextColumn::make('status')
                    ->badge()
                    ->sortable()
                    ->state(function(Student $record) use ($assessment, $assessmentTakers){
                        $starts_at = $assessment->starts_at;
                        $currenStatus = $assessmentTakers->get($record->user_id)?->status;

                        if(now() <= $starts_at){
                            return AssessmentStatus::NotStarted;
                        }

                        if(now() >= $starts_at && !$currenStatus){
                            return AssessmentStatus::Assigned;
                        }

                        return $currenStatus
;
                    })
                    ->placeholder('assigned'),
                
                TextColumn::make('tab_switches')
                    ->label('Pindah Tab')
                    ->suffix('x')
                    ->alignCenter()
                    ->color(fn (int $state): string => $state > 0 ? 'warning' : 'gray'),

                TextColumn::make('started_at')
                    ->label('Waktu Mulai')
                    ->state( fn(Student $record) =>  $assessmentTakers->get($record->user_id)?->started_at)
                    ->dateTime('d M Y, H:i')
                    ->placeholder('-')
                    ->sortable(),

                TextColumn::make('completed_at')
                    ->label('Waktu Selesai')
                    ->state( fn(Student $record) =>  $assessmentTakers->get($record->user_id)?->completed_at)
                    ->dateTime('d M Y, H:i')
                    ->placeholder('-')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('class_group_id')
                    ->label('Filter Kelas')
                    ->options(fn () => ClassGroup::pluck('class_name', 'id')->all())
                    ->searchable()
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['value'],
                        fn (Builder $query, $classGroupId): Builder => $query->whereHas(
                            'user.student',
                            fn (Builder $q): Builder => $q->where('class_group_id', $classGroupId)
                        )
                    )),

                SelectFilter::make('status')
                    ->label('Status')
                    ->options(
                        collect(AssessmentStatus::cases())
                            ->mapWithKeys(fn (AssessmentStatus $status): array => [
                                $status->value => $status->getLabel(),
                            ])
                            ->all()
                    )
                    ->query(function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;

                        if (blank($value)) {
                            return $query;
                        }

                        $assessmentId = $this->getOwnerRecord()->id;

                        if ($value === AssessmentStatus::NotStarted->value) {
                            return $query->whereDoesntHave('user.assessmentCompletions', function (Builder $q) use ($assessmentId) {
                                $q->where('assessment_id', $assessmentId);
                            });
                        }

                        return $query->whereHas('user.assessmentCompletions', function (Builder $q) use ($assessmentId, $value) {
                            $q->where('assessment_id', $assessmentId)
                            ->where('status', $value);
                        });
                    }),
            ])
            ->recordActions([
                Action::make('lihat_jawaban')
                    ->label('Assess & Grade')
                    ->icon(Heroicon::Pencil)
                    ->color('danger')
                    ->url(fn (Student $record) => AssessmentResource::getUrl('grade', [
                        'record' => $this->getOwnerRecord(),
                        'student' => $record,
                    ])),
            ]);
    }
}
