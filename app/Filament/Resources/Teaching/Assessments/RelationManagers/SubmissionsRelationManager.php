<?php

namespace App\Filament\Resources\Teaching\Assessments\RelationManagers;

use App\Filament\Resources\Teaching\Assessments\Pages\EditAssessment;
use App\Filament\Resources\Teaching\Assessments\Pages\ViewAssessment;
use App\Models\AssessmentCompletion;
use App\Models\AssessmentSubmission;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Override;

class SubmissionsRelationManager extends RelationManager
{
    protected static string $relationship = 'submissions';

    protected static ?string $title = 'Student\'s Submissions';


    public ?string $tableGrouping = 'user.id';

    

    public function isReadOnly(): bool
    {
        return false;
    }

    #[Override]
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $pageClass === ViewAssessment::class;
    }

    public function table(Table $table): Table
    {
        return $table
            ->searchable(false)
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['user', 'question.section']))
            
            ->groups([
                Group::make('question.id')
                    ->label('Nomor Soal (Per-Soal)')
                    ->getTitleFromRecordUsing(function (AssessmentSubmission $record): string {
                        $q = $record->question;
                        if (! $q) {
                            return 'Soal';
                        }

                        $sectionLabel = $q->section ? "[{$q->section->title}] " : '';
                        $type = $q->type instanceof \BackedEnum
                            ? strtoupper($q->type->value)
                            : strtoupper((string) $q->type);
                        $plainPrompt = str(strip_tags((string) $q->prompt))->limit(60);

                        return "{$sectionLabel}Soal #{$q->order_num} ({$type} • {$q->max_score} Pts) — {$plainPrompt}";
                    })
                    ->collapsible(),

                Group::make('user.name')
                    ->label('Nama Siswa (Per-Siswa)')
                    ->getDescriptionFromRecordUsing(function (AssessmentSubmission $record): string {
                        $completion = AssessmentCompletion::where('assessment_id', $this->getOwnerRecord()->id)
                            ->where('user_id', $record->user_id)
                            ->first();

                        $total = number_format((float) ($completion?->final_score ?? 0), 1);

                        return "Total Skor Akhir: {$total} Pts";
                    })
                    ->collapsible(),
            ])
            ->groupingSettingsHidden()
            ->defaultGroup('user.name')

            ->columns([
                TextColumn::make('user.name')
                    ->label('Nama Siswa')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('question.order_num')
                    ->label('No. Soal')
                    ->formatStateUsing(fn ($state): string => 'Q' . $state)
                    ->badge()
                    ->color('warning')
                    ->sortable(),

                TextColumn::make('question.type')
                    ->label('Tipe')
                    ->formatStateUsing(fn ($state): string => $state instanceof \BackedEnum ? strtoupper($state->value) : strtoupper((string) $state))
                    ->badge()
                    ->color('gray'),
                TextColumn::make('question.correct_comanswer'),
                TextColumn::make('answer_preview')
                    ->label('Jawaban / Rekaman Siswa')
                    ->state(function (AssessmentSubmission $record): string {
                        if (filled($record->recording_path)) {
                            return '[Rekaman Suara • ' . ($record->attempts_used ?? 1) . 'x percobaan]';
                        }

                        return filled($record->answer)
                            ? str(strip_tags((string) $record->answer))->limit(60)->toString()
                            : '(Kosong)';
                    })
                    ->description(fn (AssessmentSubmission $record): ?string => filled($record->teacher_feedback)
                        ? 'Feedback: ' . str($record->teacher_feedback)->limit(45)
                        : null
                    ),

                TextInputColumn::make('score')
                    ->label('Skor')
                    ->type('number')
                    ->rules(['nullable', 'numeric', 'min:0'])
                    ->afterStateUpdated(function (AssessmentSubmission $record, $state): void {
                        $maxScore = (float) ($record->question?->max_score ?? 100);
                        $clamped = ($state === '' || $state === null)
                            ? null
                            : max(0, min($maxScore, (float) $state));

                        if ($clamped !== $state) {
                            $record->update(['score' => $clamped]);
                        }

                        $this->recalculateStudentFinalScore((int) $record->user_id);

                        Notification::make()
                            ->title('Skor tersimpan (' . ($clamped ?? '-') . ' Pts)')
                            ->success()
                            ->duration(1500)
                            ->send();
                    }),

                TextColumn::make('question.max_score')
                    ->label('Maks.')
                    ->formatStateUsing(fn ($state): string => '/ ' . number_format((float) $state, 0) . ' Pts')
                    ->color('gray'),
            ])
            ->filtersLayout(FiltersLayout::AboveContent)
            ->filtersFormColumns(4) // 4 kolom sejajar dalam 1 baris!
            ->filters([
                // 1. Dropdown Group By menyatu dengan filter
                SelectFilter::make('grouping_mode')
                    ->label('Kelompokkan')
                    ->options([
                        'question.id' => 'Per Nomor Soal',
                        'user.name' => 'Per Nama Siswa',
                    ])
                    ->default('user.name')
                    ->selectablePlaceholder(false)
                    ->query(function (Builder $query, array $data): Builder {
                        $this->tableGrouping = $data['value'] ?? 'question.id';

                        return $query;
                    }),

                // 2. Pilih Siswa
                SelectFilter::make('user_id')
                    ->label('Pilih Siswa')
                    ->placeholder('Semua Siswa')
                    ->searchable()
                    ->preload()
                    ->options(fn (): array => AssessmentCompletion::with('user')
                        ->where('assessment_id', $this->getOwnerRecord()->id)
                        ->get()
                        ->pluck('user.name', 'user_id')
                        ->filter()
                        ->all()
                    ),

                // 3. Pilih Nomor Soal
                SelectFilter::make('assessment_question_id')
                    ->label('Pilih Nomor Soal')
                    ->placeholder('Semua Nomor Soal')
                    ->options(fn (): array => $this->getOwnerRecord()
                        ->questions()
                        ->orderBy('order_num')
                        ->get()
                        ->mapWithKeys(fn ($q) => [
                            $q->id => 'Q' . $q->order_num . ' — ' . str(strip_tags((string) $q->prompt))->limit(40),
                        ])
                        ->all()
                    ),

                // 4. Status Penilaian
                TernaryFilter::make('ungraded')
                    ->label('Status Penilaian')
                    ->placeholder('Semua Jawaban')
                    ->trueLabel('Sudah Dinilai')
                    ->falseLabel('Belum Dinilai')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereNotNull('score'),
                        false: fn (Builder $query): Builder => $query->whereNull('score'),
                    ),
            ])
            ->recordActions([
                Action::make('full_score')
                    ->label('Penuh')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->action(function (AssessmentSubmission $record): void {
                        $maxScore = (float) ($record->question?->max_score ?? 0);
                        $record->update(['score' => $maxScore]);
                        $this->recalculateStudentFinalScore((int) $record->user_id);

                        Notification::make()
                            ->title("Skor penuh ({$maxScore} Pts) diberikan")
                            ->success()
                            ->duration(1500)
                            ->send();
                    }),

                Action::make('grade_detail')
                    ->label('Detail & Nilai')
                    ->icon('heroicon-o-pencil-square')
                    ->color('primary')
                    ->modalHeading(fn (AssessmentSubmission $record): string => 'Penilaian: ' . ($record->user?->name ?? 'Siswa') . ' — Soal #' . ($record->question?->order_num ?? '-'))
                    ->modalWidth('2xl')
                    ->fillForm(fn (AssessmentSubmission $record): array => [
                        'score' => $record->score,
                        'teacher_feedback' => $record->teacher_feedback,
                    ])
                    ->schema([
                        Section::make('Konteks Pertanyaan & Kunci Jawaban')
                            ->schema([
                                TextEntry::make('question.prompt')
                                    ->label('Pertanyaan')
                                    ->html(),

                                TextEntry::make('question.correct_answer')
                                    ->label('Kunci Jawaban / Rubrik')
                                    ->visible(fn (AssessmentSubmission $record): bool => filled($record->question?->correct_answer)),
                            ]),

                        Section::make('Jawaban Siswa')
                            ->schema([
                                TextEntry::make('recording_path')
                                    ->label('Rekaman Suara Siswa')
                                    ->visible(fn (AssessmentSubmission $record): bool => filled($record->recording_path))
                                    ->state(function (AssessmentSubmission $record): HtmlString {
                                        $url = '/storage/' . ltrim((string) $record->recording_path, '/');

                                        return new HtmlString(
                                            '<audio controls class="w-full mt-1" src="' . e($url) . '"></audio>'
                                        );
                                    }),

                                TextEntry::make('answer')
                                    ->label('Jawaban Teks / Pilihan')
                                    ->visible(fn (AssessmentSubmission $record): bool => blank($record->recording_path))
                                    ->placeholder('(Siswa tidak mengisi jawaban)'),
                            ]),

                        Section::make('Penilaian Guru')
                            ->columns(1)
                            ->schema([
                                TextInput::make('score')
                                    ->label(fn (AssessmentSubmission $record): string => 'Skor (0 – ' . number_format((float) ($record->question?->max_score ?? 100), 0) . ' Pts)')
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(fn (AssessmentSubmission $record): float => (float) ($record->question?->max_score ?? 100)),

                                Textarea::make('teacher_feedback')
                                    ->label('Catatan / Feedback Guru (Opsional)')
                                    ->rows(3)
                                    ->placeholder('Tulis masukan atau evaluasi untuk siswa...'),
                            ]),
                    ])
                    ->action(function (AssessmentSubmission $record, array $data): void {
                        $record->update([
                            'score' => ($data['score'] === '' || $data['score'] === null) ? null : (float) $data['score'],
                            'teacher_feedback' => filled($data['teacher_feedback'] ?? null) ? trim((string) $data['teacher_feedback']) : null,
                        ]);

                        $this->recalculateStudentFinalScore((int) $record->user_id);

                        Notification::make()
                            ->title('Penilaian & feedback berhasil disimpan')
                            ->success()
                            ->send();
                    }),
            ]);
    }

    protected function recalculateStudentFinalScore(int $userId): void
    {
        $assessmentId = $this->getOwnerRecord()->id;
        $questionIds = $this->getOwnerRecord()->questions()->pluck('id')->all();

        $totalScore = empty($questionIds)
            ? 0
            : AssessmentSubmission::query()
                ->where('user_id', $userId)
                ->whereIn('assessment_question_id', $questionIds)
                ->sum('score');

        AssessmentCompletion::query()
            ->where('assessment_id', $assessmentId)
            ->where('user_id', $userId)
            ->update([
                'final_score' => $totalScore,
            ]);
    }
}