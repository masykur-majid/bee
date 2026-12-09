<?php

namespace App\Filament\Resources\Teaching\Assessments\RelationManagers;

use App\Filament\Resources\Teaching\Assessments\Pages\EditAssessment;
use App\Filament\Resources\Teaching\Assessments\Pages\ViewAssessment;
use App\Models\Assessment;
use App\Models\AssessmentCompletion;
use App\Models\AssessmentSubmission;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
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
                    ->label('Nama Siswa')
                    ->getDescriptionFromRecordUsing(function (Model $record): string {
                        // Ambil semua submission siswa pada assessment ini
                        $assessment = $record->question?->assessment;

                        if(!$assessment){
                            return 'Total Skor Akhir: 0.00';
                        }
                        
                        // / Ambil total skor yang didapat siswa pada assessment ini
                        $totalGetScore = (float) $assessment->submissions()
                            ->where('assessment_submissions.user_id', $record->user_id)
                            ->sum('assessment_submissions.score');
                        
                        // Ambil total maksimal poin dari SEMUA soal (standalone + section)
                        $totalMaxScore = (float) $assessment->allQuestions()->sum('max_score');

                        $finalScore = $totalMaxScore > 0
                            ? ($totalGetScore / $totalMaxScore) * 100
                            : 0;
                        return 'Total Skor Akhir: ' . number_format($finalScore, 2). ' (' . number_format($totalGetScore, 1) . ' / ' . number_format($totalMaxScore, 1) . ' Pts)';
                    })

                    ->collapsible(),
            ])
            ->groupingSettingsHidden()
            ->defaultGroup('user.name')

            ->columns([
                TextColumn::make('user.name')
                    ->label('Nama Siswa')
                    ->searchable()
                    ->size('sm')
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('question.order_num')
                    ->label('No. Soal')
                    ->size('sm')
                    ->formatStateUsing(fn ($state): string => 'Q' . $state)
                    ->badge()
                    ->color('warning')
                    ->sortable(),

                TextColumn::make('question.prompt')
                    ->label('Question')
                    ->html()
                    ->size('sm')
                    ->wrap(),

                TextColumn::make('question.correct_answer')
                    ->label('Kunci Jawaban')
                    ->size('sm')
                    ->html()
                    ->wrap(),
                
                TextColumn::make('answer_preview')
                    ->label('Jawaban')
                    ->size('sm')
                    ->html()
                    ->badge(fn (AssessmentSubmission $record): bool => blank($record->recording_path))
                    ->color(fn (AssessmentSubmission $record): string => filled($record->answer) ? 'warning' : 'gray')
                    ->state(function (AssessmentSubmission $record): HtmlString|string {
                        if (filled($record->recording_path)) {
                            $url = '/storage/' . ltrim((string) $record->recording_path, '/');
                            $playIcon = svg('heroicon-s-play', 'h-3.5 w-3.5')->toHtml();
                            $pauseIcon = svg('heroicon-s-pause', 'h-3.5 w-3.5')->toHtml();

                            return new HtmlString('
                                <div
                                    x-data="{ playing: false }"
                                    onclick="event.stopPropagation()"
                                    class="inline-flex items-center"
                                >
                                    <audio
                                        x-ref="player"
                                        preload="none"
                                        src="' . e($url) . '"
                                        x-on:play="playing = true"
                                        x-on:pause="playing = false"
                                        x-on:ended="playing = false"
                                    ></audio>

                                    <button
                                        type="button"
                                        x-on:click="playing ? $refs.player.pause() : $refs.player.play()"
                                        class="inline-flex items-center gap-1.5 rounded-md border border-gray-300 bg-white px-2.5 py-1 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700"
                                    >
                                        <span x-show="!playing" class="inline-flex items-center gap-1">
                                            ' . $playIcon . '

                                        </span>
                                        <span x-show="playing" x-cloak class="inline-flex items-center gap-1">
                                            ' . $pauseIcon . '

                                        </span>
                                    </button>
                                    <div><span class="text-xs ml-1.5">attemps: <strong>'.$record->attempts_used.'/'.$record->question?->max_attempts.'</strong></span></div>
                                </div>
                            ');
                        }

                        return filled($record->answer)
                            ? e(str(strip_tags((string) $record->answer))->limit(60)->toString())
                            : '(Kosong)';
                    })
                    ->description(fn (AssessmentSubmission $record): ?string => filled($record->teacher_feedback)
                        ? 'Feedback: ' . str($record->teacher_feedback)->limit(45)
                        : null
                    ),

                TextInputColumn::make('score')
                    ->label('Skor')
                    ->extraInputAttributes([
                        'class' => 'score-box-input',
                    ])
                    ->updateStateUsing(function (Model $record, $state) {
                        $question = $record->question;
                        $maxPoints = (float) ($question?->max_score ?? 0);
                        $cleanScore = max(0, min((float) $state, $maxPoints));

                        // 1. Simpan skor baru pada AssessmentSubmission
                        $record->update([
                            'score' => $cleanScore,
                        ]);

                        // 2. Hitung ulang Final Score = (TOTAL GET SCORE / TOTAL MAX SCORE) * 100
                        $assessment = $question?->assessment;

                        if ($assessment) {
                            $totalGet = (float) $assessment->submissions()
                                ->where('assessment_submissions.user_id', $record->user_id)
                                ->sum('assessment_submissions.score');

                            $totalMax = (float) $assessment->allQuestions()->sum('max_score');

                            $finalScore = $totalMax > 0
                                ? round(($totalGet / $totalMax) * 100, 2)
                                : 0;

                            // 3. Sinkronkan ke tabel AssessmentCompletion (tab Students Progress)
                            $assessment->completions()
                                ->where('user_id', $record->user_id)
                                ->update([
                                    'final_score' => $finalScore,
                                ]);
                        }

                        return $cleanScore;
                    })
                    ->afterStateUpdated(function ($livewire) {
                        // Paksa tabel Livewire me-render ulang agar header grup "Total Skor Akhir" langsung berubah
                        $livewire->dispatch('$refresh');
                    }),

                TextColumn::make('question.max_score')
                    ->label('Maks.')
                    ->width('1%')
                    ->extraAttributes([
                        'style' => 'padding-left: 12px !important; white-space: nowrap;',
                    ])
                    ->formatStateUsing(fn ($state): string => '/ ' . number_format((float) $state, 0) . ' Pts'),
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
                Action::make('reset_attempt')
                    ->icon(Heroicon::ArrowPath)
                    ->tooltip('reset attempt')
                    ->action(function (AssessmentSubmission $record){
                        $record->update(['attempts_used' => 0]);
                        Notification::make()
                            ->title("Kuota percobaan menjawab untuk {$record->user?->name} direset!")
                            ->success()
                            ->duration(1500)
                            ->send();
                    }),
                Action::make('full_score')
                    ->tooltip('give full score')
                    ->hiddenLabel()
                    ->icon(Heroicon::CheckCircle)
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
                    ->tooltip('See the Detail & Mark')
                    ->hiddenLabel()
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