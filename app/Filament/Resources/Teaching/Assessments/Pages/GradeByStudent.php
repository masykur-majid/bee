<?php

namespace App\Filament\Resources\Teaching\Assessments\Pages;

use App\Filament\Resources\Teaching\Assessments\AssessmentResource;
use App\Models\AssessmentCompletion;
use App\Models\AssessmentSubmission;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;

class GradeByStudent extends Page
{
    use InteractsWithRecord;

    protected static string $resource = AssessmentResource::class;

    protected string $view = 'filament.pages.grade-by-student';

    protected static ?string $title = 'Penilaian Jawaban Per-Siswa';

    public ?int $activeUserId = null;

    public string $searchStudent = '';

    public bool $onlyNeedsGrading = false;

    /** @var array<int, string|float|null> */
    public array $scores = [];

    /** @var array<int, string|null> */
    public array $feedbacks = [];

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->record->loadMissing(['sections.questions', 'questions']);

        $firstCompletion = $this->completions->first();
        if ($firstCompletion) {
            $this->selectStudent((int) $firstCompletion->user_id);
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('switch_to_by_question')
                ->label('Mode Per-Soal')
                ->icon('heroicon-o-list-bullet')
                ->color('primary')
                ->url(fn (): string => GradeByQuestion::getUrl(['record' => $this->record])),

            Action::make('back_to_edit')
                ->label('← Kembali ke Edit Assessment')
                ->color('gray')
                ->url(fn (): string => EditAssessment::getUrl(['record' => $this->record])),
        ];
    }

    /**
     * Gabungkan soal Section & Standalone sesuai urutan drag-and-drop (order_num).
     */
    #[Computed]
    public function orderedQuestions(): Collection
    {
        $units = collect();

        foreach ($this->record->sections as $section) {
            $units->push([
                'order_num' => (int) $section->order_num,
                'section'   => $section,
                'questions' => $section->questions->sortBy('order_num')->values(),
            ]);
        }

        foreach ($this->record->questions as $question) {
            $units->push([
                'order_num' => (int) $question->order_num,
                'section'   => null,
                'questions' => collect([$question]),
            ]);
        }

        $questions = collect();
        $displayNumber = 1;

        foreach ($units->sortBy('order_num') as $unit) {
            foreach ($unit['questions'] as $question) {
                $question->setRelation('section', $unit['section']);
                $question->display_number = $displayNumber++;
                $questions->push($question);
            }
        }

        return $questions->values();
    }

    /**
     * Daftar siswa yang sudah mengerjakan ujian ini (status = completed) beserta progres penilaiannya.
     */
    #[Computed]
    public function completions(): Collection
    {
        $questionIds = $this->orderedQuestions->pluck('id')->all();
        $totalQuestions = count($questionIds);

        $ungradedByUser = empty($questionIds)
            ? []
            : AssessmentSubmission::query()
                ->whereIn('assessment_question_id', $questionIds)
                ->whereNull('score')
                ->selectRaw('user_id, COUNT(*) as total')
                ->groupBy('user_id')
                ->pluck('total', 'user_id')
                ->map(fn ($v) => (int) $v)
                ->all();

        $query = AssessmentCompletion::query()
            ->with('user')
            ->where('assessment_id', $this->record->id)
            ->where('status', 'completed');

        if (filled($this->searchStudent)) {
            $term = mb_strtolower(trim($this->searchStudent));
            $query->whereHas('user', fn ($q) => $q->whereRaw('LOWER(name) LIKE ?', ["%{$term}%"]));
        }

        return $query->get()
            ->map(function (AssessmentCompletion $comp) use ($ungradedByUser, $totalQuestions) {
                $ungraded = $ungradedByUser[$comp->user_id] ?? 0;
                $comp->ungraded_count = $ungraded;
                $comp->graded_count = max(0, $totalQuestions - $ungraded);
                $comp->total_questions = $totalQuestions;

                return $comp;
            })
            ->when($this->onlyNeedsGrading, fn ($col) => $col->filter(fn ($c) => $c->ungraded_count > 0))
            ->sortBy(fn ($comp) => $comp->user?->name ?? '')
            ->values();
    }

    #[Computed]
    public function activeCompletion(): ?AssessmentCompletion
    {
        if (! $this->activeUserId) {
            return null;
        }

        return $this->completions->firstWhere('user_id', $this->activeUserId)
            ?? AssessmentCompletion::with('user')
                ->where('assessment_id', $this->record->id)
                ->where('user_id', $this->activeUserId)
                ->first();
    }

    /**
     * Map jawaban siswa aktif yang di-index berdasarkan assessment_question_id.
     *
     * @return Collection<int, AssessmentSubmission>
     */
    #[Computed]
    public function activeStudentSubmissions(): Collection
    {
        if (! $this->activeUserId) {
            return collect();
        }

        $questionIds = $this->orderedQuestions->pluck('id')->all();
        if (empty($questionIds)) {
            return collect();
        }

        return AssessmentSubmission::query()
            ->where('user_id', $this->activeUserId)
            ->whereIn('assessment_question_id', $questionIds)
            ->get()
            ->keyBy('assessment_question_id');
    }

    public function selectStudent(int $userId): void
    {
        $this->activeUserId = $userId;
        $this->loadStudentInputs();
    }

    protected function loadStudentInputs(): void
    {
        $this->scores = [];
        $this->feedbacks = [];

        foreach ($this->activeStudentSubmissions as $qId => $sub) {
            $this->scores[$qId] = $sub->score !== null ? (float) $sub->score : null;
            $this->feedbacks[$qId] = $sub->teacher_feedback ?? '';
        }
    }

    public function saveQuestionGrade(int $questionId): void
    {
        if (! $this->activeUserId) {
            return;
        }

        $question = $this->orderedQuestions->firstWhere('id', $questionId);
        if (! $question) {
            return;
        }

        $maxScore = (float) ($question->max_score ?? 100);
        $rawScore = $this->scores[$questionId] ?? null;

        if ($rawScore === '' || $rawScore === null) {
            $validatedScore = null;
        } else {
            $validatedScore = max(0, min($maxScore, (float) $rawScore));
            $this->scores[$questionId] = $validatedScore;
        }

        $feedbackText = trim((string) ($this->feedbacks[$questionId] ?? ''));

        $submission = AssessmentSubmission::firstOrCreate(
            [
                'user_id' => $this->activeUserId,
                'assessment_question_id' => $questionId,
            ],
            [
                'attempts_used' => 0,
            ]
        );

        $submission->update([
            'score' => $validatedScore,
            'teacher_feedback' => $feedbackText !== '' ? $feedbackText : null,
        ]);

        $this->recalculateCompletionTotal($this->activeUserId);

        unset($this->completions, $this->activeCompletion, $this->activeStudentSubmissions);

        Notification::make()
            ->title('Nilai soal #' . $question->display_number . ' tersimpan')
            ->success()
            ->duration(1800)
            ->send();
    }

    public function giveFullScore(int $questionId): void
    {
        $question = $this->orderedQuestions->firstWhere('id', $questionId);
        if (! $question) {
            return;
        }

        $this->scores[$questionId] = (float) $question->max_score;
        $this->saveQuestionGrade($questionId);
    }

    protected function recalculateCompletionTotal(int $userId): void
    {
        $questionIds = $this->orderedQuestions->pluck('id')->all();
        if (empty($questionIds)) {
            return;
        }

        $totalScore = AssessmentSubmission::query()
            ->where('user_id', $userId)
            ->whereIn('assessment_question_id', $questionIds)
            ->sum('score');

        AssessmentCompletion::query()
            ->where('assessment_id', $this->record->id)
            ->where('user_id', $userId)
            ->update([
                'final_score' => $totalScore,
            ]);
    }
}