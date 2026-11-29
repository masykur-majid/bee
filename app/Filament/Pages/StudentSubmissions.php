<?php

namespace App\Filament\Pages;

use App\Models\Assessment;
use App\Models\AssessmentCompletion;
use App\Models\AssessmentSubmission;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use App\Models\ClassGroup;
use Illuminate\Database\Eloquent\Builder;

class StudentSubmissions extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?string $navigationLabel = 'Hasil Ujian Siswa';

    protected static ?string $title = 'Daftar Submission Ujian Siswa';

    protected string $view = 'filament.pages.student-submissions';

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(['super_admin', 'admin']) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                AssessmentCompletion::query()
                    ->with(['user.student.classGroup', 'assessment'])
                    ->latest('completed_at')
            )
            ->columns([
                TextColumn::make('user.name')
                    ->label('Nama Siswa')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('user.student.classGroup.class_name')
                    ->label('Kelas')
                    ->badge()
                    ->color('info')
                    ->placeholder('-'),

                TextColumn::make('assessment.title')
                    ->label('Paket Ujian')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status Pengumpulan')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'completed' => 'Selesai Normal',
                        'auto_submitted' => 'Auto-Submit (Pelanggaran)',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'completed' => 'success',
                        'auto_submitted' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('tab_switches')
                    ->label('Pindah Tab')
                    ->suffix('x')
                    ->alignCenter()
                    ->color(fn (int $state): string => $state > 0 ? 'warning' : 'gray'),

                TextColumn::make('completed_at')
                    ->label('Waktu Dikumpulkan')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('assessment_id')
                    ->label('Filter Paket Ujian')
                    ->options(fn () => Assessment::pluck('title', 'id')->all())
                    ->searchable(),

                SelectFilter::make('status')
                    ->label('Status Pengumpulan')
                    ->options([
                        'completed' => 'Selesai Normal',
                        'auto_submitted' => 'Auto-Submit (Pelanggaran)',
                    ]),
                SelectFilter::make('class_group_id')
                    ->label('Filter Kelas')
                    ->options(fn () => ClassGroup::pluck('class_name', 'id')->all())
                    ->searchable()
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            $data['value'],
                            fn (Builder $query, $classGroupId): Builder => $query->whereHas(
                                'user.student',
                                fn (Builder $q): Builder => $q->where('class_group_id', $classGroupId)
                            )
                        );
                    }),
            ])
            ->recordActions([
                Action::make('detail')
                    ->label('Lihat Jawaban')
                    ->icon(Heroicon::OutlinedEye)
                    ->color('primary')
                    ->modalHeading(fn (AssessmentCompletion $record): string => "Jawaban: {$record->user->name} — {$record->assessment->title}")
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->modalContent(function (AssessmentCompletion $record) {
                        $questions = $record->assessment->questions;
                        $submissions = AssessmentSubmission::where('user_id', $record->user_id)
                            ->whereIn('assessment_question_id', $questions->pluck('id'))
                            ->get()
                            ->keyBy('assessment_question_id');

                        return view('filament.pages.submission-detail-modal', [
                            'record' => $record,
                            'questions' => $questions,
                            'submissions' => $submissions,
                        ]);
                    }),
            ]);
    }
}