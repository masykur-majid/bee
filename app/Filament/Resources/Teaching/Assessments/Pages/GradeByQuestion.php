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

class GradeByQuestion extends Page
{
    use InteractsWithRecord;

    protected static string $resource = AssessmentResource::class;

    protected string $view = 'filament.pages.grade-by-question';

    protected static ?string $title = 'Penilaian Jawaban Per-Soal';

    public ?int $activeQuestionId = null;

    public bool $onlyUngraded = false;

    /** @var array<int, string|float|null> */
    public array $scores = [];

    /** @var array<int, string|null> */
    public array $feedbacks = [];

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->record->loadMissing(['sections.questions', 'questions']);

        $firstQuestion = $this->orderedQuestions->first();
        if ($firstQuestion) {
            $this->selectQuestion($firstQuestion->id);
        }
    }

    protected function getHeaderActions(): array
    {
        return [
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

    #[Computed]
    public function activeQuestion(): mixed
    {
        return $this->orderedQuestions->firstWhere('id', $this->activeQuestionId)
            ?? $this->orderedQuestions->first();
    }

    /**
     * Ambil daftar user_id yang sudah menyelesaikan ujian ini (status = completed).
     *
     * @return array<int, int>
     */
    #[Computed]
    public function completedUserIds(): array
    {
        return AssessmentCompletion::query()
            ->where('assessment_id', $this->record->id)
            ->where('status', 'completed')
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Hitung jumlah jawaban belum dinilai per soal untuk badge di Stepper atas.
     *
     * @return array<int, int>
     */
    #[Computed]
    public function ungradedCounts(): array
    {
        $questionIds = $this->orderedQuestions->pluck('id')->all();
        $userIds = $this->completedUserIds;

        if (empty($questionIds) || empty($userIds)) {
            return [];
        }

        return AssessmentSubmission::query()
            ->whereIn('assessment_question_id', $questionIds)
            ->whereIn('user_id', $userIds)
            ->whereNull('score')
            ->selectRaw('assessment_question_id, COUNT(*) as total')
            ->groupBy('assessment_question_id')
            ->pluck('total', 'assessment_question_id')
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    #[Computed]
    public function activeSubmissions(): Collection
    {
        $question = $this->activeQuestion;
        $userIds = $this->completedUserIds;

        if (! $question || empty($userIds)) {
            return collect();
        }

        $query = AssessmentSubmission::query()
            ->with(['user'])
            ->where('assessment_question_id', $question->id)
            ->whereIn('user_id', $userIds);

        if ($this->onlyUngraded) {
            $query->whereNull('score');
        }

        return $query->get()->sortBy(fn ($sub) => $sub->user?->name ?? '')->values();
    }

    public function selectQuestion(int $questionId): void
    {
        $this->activeQuestionId = $questionId;
        $this->loadSubmissionInputs();
    }

    public function updatedOnlyUngraded(): void
    {
        $this->loadSubmissionInputs();
    }

    protected function loadSubmissionInputs(): void
    {
        $this->scores = [];
        $this->feedbacks = [];

        foreach ($this->activeSubmissions as $sub) {
            $this->scores[$sub->id] = $sub->score !== null ? (float) $sub->score : null;
            $this->feedbacks[$sub->id] = $sub->teacher_feedback ?? '';
        }
    }

    public function saveSubmissionGrade(int $submissionId): void
    {
        $questionIds = $this->orderedQuestions->pluck('id')->all();
        $submission = AssessmentSubmission::with('question')->find($submissionId);

        if (! $submission || ! in_array((int) $submission->assessment_question_id, $questionIds, true)) {
            return;
        }

        $maxScore = (float) ($submission->question?->max_score ?? 100);
        $rawScore = $this->scores[$submissionId] ?? null;

        if ($rawScore === '' || $rawScore === null) {
            $validatedScore = null;
        } else {
            $validatedScore = max(0, min($maxScore, (float) $rawScore));
            $this->scores[$submissionId] = $validatedScore;
        }

        $feedbackText = trim((string) ($this->feedbacks[$submissionId] ?? ''));

        $submission->update([
            'score' => $validatedScore,
            'teacher_feedback' => $feedbackText !== '' ? $feedbackText : null,
        ]);

        $this->recalculateCompletionTotal((int) $submission->user_id);

        unset($this->ungradedCounts);

        Notification::make()
            ->title('Nilai tersimpan')
            ->success()
            ->duration(1800)
            ->send();
    }

    public function giveFullScore(int $submissionId): void
    {
        $question = $this->activeQuestion;
        if (! $question) {
            return;
        }

        $this->scores[$submissionId] = (float) $question->max_score;
        $this->saveSubmissionGrade($submissionId);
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