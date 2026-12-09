<?php

namespace App\Filament\Resources\StudentArea\Pages;

use App\Enums\QuestionType;
use App\Models\Assessment;
use App\Models\AssessmentCompletion;
use App\Models\AssessmentQuestion;
use App\Models\AssessmentSection;
use App\Models\AssessmentSubmission;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\WithFileUploads;

class AssessmentRoom extends Page
{
    use WithFileUploads;

    protected static ?string $slug = 'assessment-room';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.assessment-room';

    public Assessment $record;
    public AssessmentCompletion $completion;

    public int $currentUnitIndex = 0;
    public ?int $targetQuestionId = null;

    public array $answers = [];
    public array $attemptsUsed = [];
    public array $recordingUrls = [];
    public array $audioBlobs = [];
    public array $sectionPlays = [];

    public int $violationCount = 0;
    public int $maxViolations = 6;

    public function mount(int|string|null $record = null): void
    {
        $assessmentId = $record
            ?? request()->query('assessment')
            ?? session('active_assessment_id')
            ?? session('assessment_id');

        if (! $assessmentId) {
            $this->redirect(AssessmentLobby::getUrl(), navigate: true);
            return;
        }

        // Hanya muat soal yang berstatus aktif (is_active = true)
        $this->record = Assessment::findOrFail($assessmentId);

        $this->completion = AssessmentCompletion::firstOrCreate(
            [
                'assessment_id' => $this->record->id,
                'user_id'       => auth()->id(),
            ],
            [
                'started_at'    => now(),
                'status'        => 'in_progress',
                'tab_switches'  => 0,
                'section_plays' => [],
            ]

            
        );

        if (! $this->completion->started_at) {
            $this->completion->update([
                'started_at' => now(),
                'status'     => 'in_progress',
            ]);
        }

        if ($this->completion->status === 'completed') {
            $this->redirect(AssessmentLobby::getUrl(), navigate: true);
            return;
        }

        $this->violationCount = (int) ($this->completion->tab_switches ?? 0);
        $this->sectionPlays = $this->completion->section_plays ?? [];

        // Hydrate existing submissions untuk soal-soal aktif yang sedang dikerjakan
        $activeQuestionIds = $this->flatQuestions->pluck('id');
        $submissions = AssessmentSubmission::where('user_id', auth()->id())
            ->whereIn('assessment_question_id', $activeQuestionIds)
            ->get()
            ->keyBy('assessment_question_id');

        foreach ($this->flatQuestions as $question) {
            $sub = $submissions->get($question->id);
            $this->answers[$question->id] = $sub?->answer;
            $this->attemptsUsed[$question->id] = (int) ($sub?->attempts_used ?? 0);
            $this->recordingUrls[$question->id] = ($sub?->recording_path && Storage::disk('public')->exists($sub->recording_path))
                ? Storage::disk('public')->url($sub->recording_path)
                : null;
        }
    }

    /**
     * Build ordered Page Units (hanya merender section yang memiliki minimal 1 soal aktif).
     */
    #[Computed]
    public function pageUnits(): Collection
    {
        $rawUnits = collect();

        // Ambil section milik assessment ini beserta soal aktifnya saja
        $sections = AssessmentSection::where('assessment_id', $this->record->id)
            ->with(['questions' => fn ($q) => $q->where('is_active', true)->orderBy('order_num')])
            ->orderBy('order_num')
            ->get();

        foreach ($sections as $section) {
            $sectionQuestions = $section->questions;
            if ($sectionQuestions->isEmpty()) {
                continue;
            }

            $rawUnits->push([
                'key'       => 'section-' . $section->id,
                'type'      => 'section',
                'order_num' => (int) $section->order_num,
                'section'   => $section,
                'questions' => $sectionQuestions,
            ]);
        }

        // Ambil soal standalone milik assessment ini yang aktif saja
        $standaloneQuestions = AssessmentQuestion::where('assessment_id', $this->record->id)
            ->whereNull('assessment_section_id')
            ->where('is_active', true)
            ->orderBy('order_num')
            ->get();

        foreach ($standaloneQuestions as $question) {
            $rawUnits->push([
                'key'       => 'question-' . $question->id,
                'type'      => 'standalone',
                'order_num' => (int) $question->order_num,
                'section'   => null,
                'questions' => collect([$question]),
            ]);
        }

        $displayNumber = 1;

        return $rawUnits
            ->sortBy('order_num')
            ->values()
            ->map(function (array $unit) use (&$displayNumber): array {
                $mappedQuestions = $unit['questions']->map(function ($q) use (&$displayNumber) {
                    $q->display_number = $displayNumber++;
                    return $q;
                });

                $unit['questions'] = $mappedQuestions;
                $unit['start_num'] = $mappedQuestions->first()->display_number;
                $unit['end_num']   = $mappedQuestions->last()->display_number;

                return $unit;
            });
    }

    #[Computed]
    public function flatQuestions(): Collection
    {
        return $this->pageUnits->flatMap(fn (array $unit) => $unit['questions'])->values();
    }

    #[Computed]
    public function remainingSeconds(): int
    {
        $startedAt = $this->completion->started_at ?? now();
        $endsAt = $startedAt->copy()->addMinutes((int) $this->record->duration_minutes);

        if ($this->record->ends_at && $this->record->ends_at->lt($endsAt)) {
            $endsAt = $this->record->ends_at;
        }

        return max(0, (int) now()->diffInSeconds($endsAt, false));
    }

    #[Computed]
    public function hasAudioQuestions(): bool
    {
        return $this->flatQuestions->contains(function ($q): bool {
            $type = $q->type instanceof \BackedEnum ? $q->type->value : (string) $q->type;
            return in_array($type, [QuestionType::Audio->value, 'speaking'], true);
        });
    }

    public function goToUnit(int $unitIndex, ?int $scrollToQuestionId = null): void
    {
        if ($unitIndex < 0 || $unitIndex >= $this->pageUnits->count()) {
            return;
        }

        $this->currentUnitIndex = $unitIndex;
        $this->targetQuestionId = $scrollToQuestionId;

        if ($scrollToQuestionId) {
            $this->dispatch('scroll-to-question', questionId: $scrollToQuestionId);
        } else {
            $this->dispatch('scroll-to-top');
        }
    }

    /**
     * Server-enforced play counter for Section Audio & Standalone Question Audio
     */
    public function consumeAudioPlay(string $scope, int $targetId): array
    {
        $this->completion->refresh();

        if ($scope === 'section') {
            $section = AssessmentSection::where('assessment_id', $this->record->id)->findOrFail($targetId);
            $result = $this->completion->incrementSectionPlay($section->id, $section->max_plays);
        } else {
            $question = AssessmentQuestion::where('assessment_id', $this->record->id)
                ->where('is_active', true)
                ->findOrFail($targetId);

            $plays = $this->completion->section_plays ?? [];
            $key = 'q_' . $question->id;
            $current = (int) ($plays[$key] ?? 0);
            $max = $question->max_attempts ? (int) $question->max_attempts : null;

            if ($max !== null && $current >= $max) {
                $result = ['allowed' => false, 'used' => $current];
            } else {
                $plays[$key] = $current + 1;
                $this->completion->update(['section_plays' => $plays]);
                $result = ['allowed' => true, 'used' => $plays[$key]];
            }
        }

        $this->sectionPlays = $this->completion->fresh()->section_plays ?? [];

        return $result;
    }

    public function saveTextAnswer(int $questionId, mixed $value): void
    {
        $questionExists = AssessmentQuestion::where('assessment_id', $this->record->id)
            ->where('id', $questionId)
            ->where('is_active', true)
            ->exists();

        if (! $questionExists) {
            return;
        }

        $this->answers[$questionId] = $value;

        AssessmentSubmission::updateOrCreate(
            [
                'user_id'                => auth()->id(),
                'assessment_question_id' => $questionId,
            ],
            [
                'answer'       => is_string($value) ? trim($value) : $value,
                'submitted_at' => now(),
            ]
        );
    }

    public function saveRecordedAudio(int $questionId): void
    {
        $question = AssessmentQuestion::where('assessment_id', $this->record->id)
            ->where('is_active', true)
            ->findOrFail($questionId);

        $blob = $this->audioBlobs[$questionId] ?? null;

        if (! $blob) {
            return;
        }

        $submission = AssessmentSubmission::firstOrNew([
            'user_id'                => auth()->id(),
            'assessment_question_id' => $questionId,
        ]);

        $maxAttempts = (int) ($question->max_attempts ?? 3);
        if ((int) $submission->attempts_used >= $maxAttempts) {
            return;
        }

        if ($submission->recording_path && Storage::disk('public')->exists($submission->recording_path)) {
            Storage::disk('public')->delete($submission->recording_path);
        }

        $path = $blob->store("assessment-recordings/{$this->record->id}", 'public');

        $submission->recording_path = $path;
        $submission->attempts_used = (int) $submission->attempts_used + 1;
        $submission->submitted_at = now();
        $submission->save();

        $this->attemptsUsed[$questionId] = $submission->attempts_used;
        $this->recordingUrls[$questionId] = Storage::disk('public')->url($path);
        unset($this->audioBlobs[$questionId]);
    }

    public function recordViolation(string $reason): void
    {
        $this->completion->increment('tab_switches');
        $this->violationCount = (int) $this->completion->fresh()->tab_switches;

        if ($this->violationCount >= $this->maxViolations) {
            $this->submitAssessment(autoSubmitted: true);
        }
    }

    public function submitAssessment(bool $autoSubmitted = false): void
    {
        // 1. Auto-grade Multiple Choice untuk soal aktif yang baru dikerjakan
        foreach ($this->flatQuestions as $question) {
            $type = $question->type instanceof \BackedEnum ? $question->type->value : (string) $question->type;

            if ($type === QuestionType::MultipleChoice->value && filled($question->correct_answer)) {
                $sub = AssessmentSubmission::where('user_id', auth()->id())
                    ->where('assessment_question_id', $question->id)
                    ->first();

                if ($sub) {
                    $isCorrect = strcasecmp(trim((string) $sub->answer), trim((string) $question->correct_answer)) === 0;
                    $sub->update([
                        'score' => $isCorrect ? (float) $question->max_score : 0,
                    ]);
                }
            }
        }

        // 2. Hitung final_score dari SELURUH soal dalam paket ujian (skor lama + skor susulan)
        $allAssessmentQuestionIds = AssessmentQuestion::where('assessment_id', $this->record->id)
            ->pluck('id');

        $totalScore = AssessmentSubmission::where('user_id', auth()->id())
            ->whereIn('assessment_question_id', $allAssessmentQuestionIds)
            ->sum('score');

        $this->completion->update([
            'status'       => 'completed',
            'completed_at' => now(),
            'final_score'  => $totalScore,
        ]);

        session()->forget(['active_assessment_id', 'assessment_id']);

        $this->redirect(AssessmentLobby::getUrl(), navigate: true);
    }

    public function hasTopbar(): bool
    {
        return false;
    }

    public function hasSidebar(): bool
    {
        return false;
    }
}