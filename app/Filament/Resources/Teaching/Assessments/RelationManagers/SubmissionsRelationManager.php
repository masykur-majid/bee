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
                                    x-data="{
                                        playing: false,
                                        unsupported: false,
                                        current: 0,
                                        duration: 0,
                                        fmt(s) {
                                            if (!isFinite(s) || isNaN(s) || s <= 0) return \'0:00\';
                                            const m = Math.floor(s / 60);
                                            const sec = Math.floor(s % 60);
                                            return m + \':\' + String(sec).padStart(2, \'0\');
                                        },
                                        toggle() {
                                            const audio = this.$refs.player;
                                            if (this.playing) {
                                                audio.pause();
                                            } else {
                                                audio.play().catch(() => { this.unsupported = true; });
                                            }
                                        },
                                        seek(e) {
                                            const audio = this.$refs.player;
                                            if (!isFinite(audio.duration) || audio.duration <= 0) return;
                                            const rect = e.currentTarget.getBoundingClientRect();
                                            const ratio = Math.max(0, Math.min(1, (e.clientX - rect.left) / rect.width));
                                            audio.currentTime = ratio * audio.duration;
                                        }
                                    }"
                                    onclick="event.stopPropagation()"
                                    class="flex flex-nowrap items-center gap-2.5"
                                >
                                    <audio
                                        x-ref="player"
                                        preload="none"
                                        src="' . e($url) . '"
                                        x-on:error="unsupported = true; playing = false"
                                        x-on:loadedmetadata="
                                            if ($el.duration === Infinity || isNaN($el.duration)) {
                                                $el.currentTime = 1e101;
                                                $el.ontimeupdate = () => { $el.ontimeupdate = null; duration = $el.duration || 0; $el.currentTime = 0; };
                                            } else {
                                                duration = $el.duration || 0;
                                            }
                                        "
                                        x-on:durationchange="if (isFinite($el.duration)) duration = $el.duration"
                                        x-on:timeupdate="current = $el.currentTime || 0; if (isFinite($el.duration) && $el.duration > 0) duration = $el.duration"
                                        x-on:play="playing = true"
                                        x-on:pause="playing = false"
                                        x-on:ended="playing = false; current = 0"
                                    ></audio>

                                    <template x-if="!unsupported">
                                        <div class="inline-flex h-8 w-48 shrink-0 items-center gap-2 rounded-full border border-gray-300 bg-gray-100 px-2.5 dark:border-gray-600 dark:bg-gray-800">
                                            <button
                                                type="button"
                                                x-on:click="toggle()"
                                                class="flex h-5 w-5 shrink-0 items-center justify-center text-gray-800 hover:text-amber-600 dark:text-gray-100"
                                            >
                                                <svg x-show="!playing" class="h-4 w-4 fill-current" viewBox="0 0 20 20"><path d="M6.3 2.84A1.5 1.5 0 0 0 4 4.11v11.78a1.5 1.5 0 0 0 2.3 1.27l9.344-5.891a1.5 1.5 0 0 0 0-2.538L6.3 2.841Z"/></svg>
                                                <svg x-show="playing" x-cloak class="h-4 w-4 fill-current" viewBox="0 0 20 20"><path d="M5.75 3a.75.75 0 0 0-.75.75v12.5c0 .414.336.75.75.75h1.5a.75.75 0 0 0 .75-.75V3.75A.75.75 0 0 0 7.25 3h-1.5ZM12.75 3a.75.75 0 0 0-.75.75v12.5c0 .414.336.75.75.75h1.5a.75.75 0 0 0 .75-.75V3.75a.75.75 0 0 0-.75-.75h-1.5Z"/></svg>
                                            </button>

                                            <span class="shrink-0 font-mono text-[11px] font-semibold text-gray-700 dark:text-gray-200" x-text="fmt(current) + (duration > 0 ? \' / \' + fmt(duration) : \'\')"></span>

                                            <div
                                                x-on:click="seek($event)"
                                                class="relative h-1.5 flex-1 cursor-pointer overflow-hidden rounded-full bg-gray-300 dark:bg-gray-600"
                                            >
                                                <div
                                                    class="h-full bg-amber-400 transition-all duration-100"
                                                    :style="\'width: \' + (duration > 0 ? Math.min(100, (current / duration) * 100) : (playing ? 100 : 0)) + \'%\'"
                                                ></div>
                                            </div>
                                        </div>
                                    </template>

                                    <template x-if="unsupported">
                                        <a
                                            href="' . e($url) . '"
                                            download
                                            class="inline-flex h-8 w-48 shrink-0 items-center justify-center rounded-full border border-amber-400 bg-amber-50 px-3 text-[11px] font-semibold text-amber-800 hover:bg-amber-100"
                                        >
                                            WebM Audio (Download)
                                        </a>
                                    </template>

                                    <span class="whitespace-nowrap text-xs text-gray-600 dark:text-gray-400">
                                        attempts: <strong>' . $record->attempts_used . '/' . $record->question?->max_attempts . '</strong>
                                    </span>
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