<?php

namespace App\Filament\Resources\Teaching\Assessments\Pages;

use App\Enums\QuestionType;
use App\Filament\Resources\Teaching\Assessments\AssessmentResource;
use App\Models\AssessmentCompletion;
use App\Models\AssessmentQuestion;
use App\Models\AssessmentSubmission;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Panel;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Computed;
use Override;

class ViewStudentSubmissions extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = AssessmentResource::class;
    
    protected string $view = 'filament-panels::pages.page';

    public User $student;

    public ?AssessmentCompletion $completion = null;

    
    public function mount(int|string $record, int|string $user): void
    {
        $this->record = $this->resolveRecord($record);
        $this->student = User::findOrFail($user);

        $this->completion = AssessmentCompletion::where('assessment_id', $this->record->id)->where('user_id', $this->student->id)->first();
    }

    #[Override]
    public function getTitle(): string|Htmlable
    {
        return "Lembar Jawaban {$this->student->name}";
    }

    #[Override]
    public function getSubheading(): string|Htmlable|null
    {
        $rawScore = (float) ($this->completion?->final_score ?? 0);
        $score = number_format($rawScore, 2);

        $formatColor = match(true){
            $rawScore >= 80 => 'text-emerald-600',
            $rawScore >= 70 => 'text-amber-600',
            default => 'text-rose-600',
        };

        return new HtmlString("{$this->record->title} - <strong>Final Score: <span class='font-extrabold {$formatColor}'>{$score}</span></strong>");
    }


    #[Override]
    protected function getHeaderActions(): array
    {
        return[
            Action::make('back')
                ->label('Back')
                ->icon(Heroicon::Home)
                ->color('primary')
                ->url(AssessmentResource::getUrl('view', ['record' => $this->record])),
            
            Action::make('prev')
                ->label('Previous Submission')
                ->icon(Heroicon::ArrowLeftCircle)
                ->color('primary')
                ->url(fn () => AssessmentResource::getUrl('student-submissions', [
                    'record' => $this->record,
                    'user' => $this->prevCompletedStudent()->id,
                ]))
                ->visible(fn () => $this->prevCompletedStudent !== null),

            Action::make('next')
                ->label('Next Submission')
                ->icon(Heroicon::ArrowRightCircle)
                ->iconPosition(IconPosition::After)
                ->color('primary')
                ->url(fn () => AssessmentResource::getUrl('student-submissions', [
                    'record' => $this->record,
                    'user' => $this->nextCompletedStudent->id,
                ]))
                ->visible(fn () => $this->nextCompletedStudent !== null)
        ];
    }

    #[Override]
    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->table,
            ]);
    }

    #[Computed]
    public function nextCompletedStudent(): ?User
    {
        return User::query()
            ->join('assessment_completions as completions', 'completions.user_id', '=', 'users.id')
            ->where('completions.assessment_id', $this->record->id)
            ->where('completions.status', 'completed')
            ->where(function (Builder $query) {
                $query->where('users.name', '>', $this->student->name)
                    ->orWhere(function (Builder $query) {
                        $query->where('users.name', $this->student->name)
                            ->where('users.id', '>', $this->student->id);
                    });
            })
            ->orderBy('users.name')
            ->orderBy('users.id')
            ->select('users.*')
            ->first();
    }

    #[Computed]
    public function prevCompletedStudent(): ?User
    {
        return User::query()
            ->join('assessment_completions as completions', 'completions.user_id', '=', 'users.id')
            ->where('completions.assessment_id', $this->record->id)
            ->where('completions.status', 'completed')
            ->where(function (Builder $query) {
                $query->where('users.name', '<', $this->student->name)
                    ->orWhere(function (Builder $query) {
                        $query->where('users.name', $this->student->name)
                            ->where('users.id', '<', $this->student->id);
                    });
            })
            ->orderBy('users.name')
            ->orderBy('users.id')
            ->select('users.*')
            ->first();
    }
    
    public function jumpToPage(int|string $page): void
    {
        $targetPage = max(1, (int) $page);

        $this->setPage($targetPage, 'page');
        $this->flushCachedTableRecords();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                AssessmentQuestion::query()->where(function(Builder $query){
                    $query->where('assessment_id', $this->record->id)
                        ->orWhereHas('section', fn($q) => $q->where('assessment_id', $this->record->id));
                })
                ->with([
                    'section',
                    'submissions' => fn($q) => $q->where('user_id', $this->student->id),
                ])
                ->orderBy('order_num')
            
            )

            ->contentGrid([
                'default' => 1,
            ])
            ->extraAttributes([
                'class' => '[&_.fi-ta-pagination]:hidden',
            ])
            ->recordClasses([
                '!border-0 !ring-0 !p-o !shadow-none !bg-transparent',
            ])
            ->paginated([1])
            ->defaultPaginationPageOption(1)
            ->extremePaginationLinks()
            ->header(fn () => view('components.go-to-page', [
                'records' => $this->getTableRecords(),
            ]))
            ->columns([
                Stack::make([
                    //header kartu soal
                    Split::make([
                        TextColumn::make('order_num')
                            ->formatStateUsing(function(AssessmentQuestion $record) {
                                $section = ($record->section?->title != "" || $record->section?->title != null)  ? "{$record->section->title}" : 'No Section';
                                $type =  $record->type->getlabel();
                                return "Question #{$record->order_num} - {$type} - {$section}";
                            })
                            ->badge()
                            ->color('info')
                            ->size(TextSize::Small)
                            ->weight(FontWeight::ExtraBold),
                        
                        TextColumn::make('score_badge')
                            ->state(function(AssessmentQuestion $record){
                                $submission = $record->submissions->first();
                                $attempts = $submission?->attempts_used ?? 0;
                                $scoreText = $submission?->score !== null ? "Score: {$submission->score} / {$record->max_score} pts" : "Belum Dinilai";

                                return "{$scoreText}  |  Attempts: {$attempts} / {$record->max_attempts}";
                            })
                            ->badge()
                            ->alignEnd()
                    ]),

                    //teks pertanyaan
                    TextColumn::make('prompt')
                        ->formatStateUsing(fn (?string $state): HtmlString => new HtmlString(
                            '<div class="fi-prose prose prose-sm max-w-none dark:prose-invert">' . ($state ?? '') . '</div>'
                        ))
                        ->wrap()
                        ->extraAttributes(['class' => 'pt-3 pb-2']),
                    
                    TextColumn::make('options_block')
                        ->state(fn (AssessmentQuestion $record): ?HtmlString => $this->renderOptionsBlock($record))
                        ->visible(fn (?AssessmentQuestion $record) => $record?->type === QuestionType::MultipleChoice),
                    
                    Panel::make([
                        TextColumn::make('student_anser')
                            ->state('Response')
                            ->extraAttributes(['class' => 'text-xs font-bold']),
                        
                        TextColumn::make('students_answer')
                            ->state(function (AssessmentQuestion $record){
                                $answer = trim((string) ($record->submissions->first()?->answer ?? ''));

                                return $answer !== ''
                                    ? new HtmlString(nl2br(e($answer)))
                                    : new HtmlString("<span class='italic text-xs'>No Answer</span>");
                            }),

                        ViewColumn::make('student_audio')
                            ->view('components.play-audio')
                            ->visible(fn (?AssessmentQuestion $record): bool => filled($record?->submissions->first()?->recording_path)),
                    ])
                    ->extraAttributes(['class' => 'mb-5 mt-6'])
                    ->visible(fn (?AssessmentQuestion $record) => $record?->type !== QuestionType::MultipleChoice),

                    Split::make([
                        TextColumn::make('correct_answer')
                            ->description('Correct Answer / Scoring Guidelines:', position: 'above')
                            ->badge()
                            ->color('success')
                            ->weight(FontWeight::Black)
                            ->extraAttributes([
                                'class' => '[&_.fi-badge]:font-bold',
                                'style' => 'margin-right: auto;',
                            ])
                            ->hidden(fn (?AssessmentQuestion $record) => $record?->type === QuestionType::MultipleChoice),
                        
                        TextColumn::make('max_score_btn')
                            ->state('Give Max Score')
                            ->badge()
                            ->color('success')
                            ->icon('heroicon-m-check')
                            ->grow(false)
                            ->action(fn (AssessmentQuestion $record) => $this->setMaxScore($record->id))
                            ->extraAttributes([
                                'style' => 'cursor: pointer; width: fit-content; max-width: fit-content;',
                                'class' => '[&_.fi-badge]:h-9 [&_.fi-badge]:px-3 [&_.fi-badge]:text-sm [&_.fi-badge]:rounded-lg [&_.fi-badge]:flex [&_.fi-badge]:items-center',
                            ]),
                            
                        TextInputColumn::make('input_score')
                            ->alignEnd()
                            ->type('number')
                            ->rules(fn($record) => ['nullable', 'numeric', 'min:0', 'max:'.(float) $record->max_score])
                            ->step(0.5)
                            ->placeholder('0')
                            ->prefix('score')
                            ->suffix(fn($record)=> "of " . $record->max_score)
                            ->grow(false)
                            ->state(function (AssessmentQuestion $record): ?string {
                                $score = $record->submissions->first()?->score;

                                if ($score === null) {
                                    return null;
                                }

                                // Hapus .00 yang tidak perlu (10.00 -> 10, 8.50 -> 8.5)
                                return rtrim(rtrim(number_format((float) $score, 2, '.', ''), '0'), '.');
                            })
                            ->updateStateUsing(function ($record, $state){
                                $submission = $record->submissions()->firstOrCreate(
                                    ['user_id' => $this->student->id],
                                    ['assessment_question_id' => $record->id]
                                );
                                $submission->update([
                                    'score' => filled($state) ? (float) $state : null,
                                ]);

                                $this->recalculateStudentFinalScore();

                                return $state;
                            })
                            ->extraAttributes([
                                'style' => 'width: fit-content; max-width: fit-content;',
                            ])
                            ->extraInputAttributes(fn (?AssessmentQuestion $record): array => [
                                'min' => 0,
                                'max' => (float) ($record?->max_score ?? 0),
                                'maxlength' => 5,
                                'oninput' => 'if (this.value.length > 5) this.value = this.value.slice(0, 5); if (parseFloat(this.value) > ' . (float) ($record?->max_score ?? 0) . ') this.value = ' . (float) ($record?->max_score ?? 0) . ';',
                                'style' => 'width: 4.5rem; max-width: 4.5rem; text-align: center;',
                            ]),
                    ])->extraAttributes([
                        'style' => 'display: flex; justify-content: flex-end; align-items: flex-end; gap: 0.75rem; width: 100%;',
                    ]),
                ])    
            ]);
    }


    //tampilan untuk opsi pilihan ganda
    protected function renderOptionsBlock(AssessmentQuestion $record): ?HtmlString
    {
        $type = $record->type instanceof QuestionType
            ? $record->type->value
            : (string) $record->type;

        if ($type !== QuestionType::MultipleChoice->value || blank($record->options)) {
            return null;
        }

        $options = is_array($record->options)
            ? $record->options
            : (json_decode((string) $record->options, true) ?? []);

        if ($options === []) {
            return null;
        }

        $studentAnswer = trim((string) ($record->submissions->first()?->answer ?? ''));
        $correctAnswer = trim((string) ($record->correct_answer ?? ''));

        $itemsHtml = '';

        foreach ($options as $key => $text) {
            $keyStr = trim((string) $key);
            $isCorrect = strcasecmp($keyStr, $correctAnswer) === 0;
            $isStudentChoice = strcasecmp($keyStr, $studentAnswer) === 0;

            $cardClass = match (true) {
                $isCorrect => 'border-emerald-300 bg-emerald-50 text-emerald-900 dark:border-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-200',
                $isStudentChoice && ! $isCorrect => 'border-rose-300 bg-rose-50 text-rose-900 dark:border-rose-700 dark:bg-rose-950/40 dark:text-rose-200',
                default => 'border-gray-200 bg-white text-gray-700 dark:border-gray-700 dark:bg-gray-900/40 dark:text-gray-300',
            };

            $badges = '';
            if ($isStudentChoice) {
                $badgeColor = $isCorrect ? 'bg-emerald-600 text-white' : 'bg-rose-600 text-white';
                $badges .= "<span class=\"rounded px-1.5 py-0.5 text-[11px] font-medium {$badgeColor}\">Student Answer</span>";
            }
            if ($isCorrect) {
                $badges .= '<span class="rounded bg-emerald-100 px-1.5 py-0.5 text-[11px] font-medium text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-300">Key</span>';
            }

            $escapedKey = e($keyStr);
            $escapedText = e((string) $text);

            $itemsHtml .= <<<HTML
                <div class="flex items-start justify-between gap-3 rounded-lg border px-3 py-2 text-sm {$cardClass}">
                    <div class="flex items-start gap-2.5">
                        <span class="font-bold">{$escapedKey}.</span>
                        <span>{$escapedText}</span>
                    </div>
                    <div class="flex shrink-0 items-center gap-1.5">{$badges}</div>
                </div>
            HTML;
        }

        return new HtmlString(<<<HTML
            <div class="space-y-1.5 pb-5">
                <div class=" text-xs font-semibold tracking-wider text-gray-500">
                    Answer Option
                </div>
                <div class="space-y-2">
                    {$itemsHtml}
                </div>
            </div>
        HTML);
    }

    protected function recalculateStudentFinalScore(): void
    {
        $questionIds = AssessmentQuestion::query()
            ->where('assessment_id', $this->record->id)
            ->pluck('id');

        $totalScore = (float) AssessmentSubmission::query()
            ->whereIn('assessment_question_id', $questionIds)
            ->where('user_id', $this->student->id)
            ->sum('score');
        
        $maxTotalScore = (float) AssessmentQuestion::query()
            ->where('assessment_id', $this->record->id)
            ->sum('max_score');

        $finalScore = $maxTotalScore > 0 ? round(($totalScore/$maxTotalScore)*100, 2) : 0;

        AssessmentCompletion::updateOrCreate(
            [
                'assessment_id' => $this->record->id,
                'user_id' => $this->student->id,
            ],
            [
                'final_score' => $finalScore,
            ]
        );
    }

    public function setMaxScore(int $questionId): void
    {
        $question = AssessmentQuestion::findOrFail($questionId);
        $maxScore = (float) $question->max_score;

        $submission = $question->submissions()->firstOrCreate(
            ['user_id' => $this->student->id],
            ['assessment_question_id' => $question->id]
        );

        $submission->update([
            'score' => $maxScore,
        ]);

        $this->recalculateStudentFinalScore();
    }
}
