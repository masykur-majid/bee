<?php

namespace App\Filament\Resources\StudentArea\Pages;

use App\Enums\AssessmentStatus;
use App\Filament\Resources\StudentArea\Pages\AssessmentRoom;
use App\Models\Assessment;
use App\Models\AssessmentCompletion;
use App\Models\Student;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;

class AssessmentLobby extends Page
{
    protected static ?string $slug = 'assessment-lobby';

    protected static ?string $title = 'Assessment Lobby';

    protected string $view = 'filament.pages.assessment-lobby';

    #[Computed]
    public function student(): ?Student
    {
        return Student::where('user_id', auth()->id())->first();
    }

    #[Computed]
    public function studentId(): ?int
    {
        return $this->student?->id;
    }

    #[Computed]
    public function classGroupId(): ?int
    {
        return $this->student?->class_group_id;
    }

    #[Computed]
    public function assessments(): Collection
    {
        if (! $this->studentId || ! $this->classGroupId) {
            return collect();
        }

        $now = now();

        $completions = AssessmentCompletion::where('user_id', auth()->id())
            ->get()
            ->keyBy('assessment_id');

        return Assessment::query()
            ->where('is_active', true)
            ->whereHas('classGroups', fn ($q) => $q->where('class_groups.id', $this->classGroupId))
            ->withCount('allQuestions as questions_count')
            ->orderByDesc('created_at')
            ->get()
            ->map(function (Assessment $assessment) use ($completions, $now): Assessment {
                $completion = $completions->get($assessment->id);
                $statusValue = $completion?->status instanceof \BackedEnum
                    ? $completion->status->value
                    : (string) ($completion?->status ?? '');

                $isCompleted = $statusValue === AssessmentStatus::Completed->value || $statusValue === 'completed';
                $isInProgress = $statusValue === AssessmentStatus::InProgress->value || $statusValue === 'in_progress';
                $isUpcoming = ! $isCompleted && ! $isInProgress && $assessment->starts_at && $now->lt($assessment->starts_at);
                $isExpired = ! $isCompleted && $assessment->ends_at && $now->gt($assessment->ends_at);
                $canEnter = ! $isCompleted && ! $isUpcoming && ! $isExpired;

                $assessment->student_completion = $completion;
                $assessment->is_completed = $isCompleted;
                $assessment->is_in_progress = $isInProgress;
                $assessment->is_upcoming = $isUpcoming;
                $assessment->is_expired = $isExpired;
                $assessment->can_enter = $canEnter;

                return $assessment;
            });
    }

    public function enterAssessmentRoom(int $assessmentId): void
    {
        if (! $this->studentId || ! $this->classGroupId) {
            Notification::make()
                ->title('Student profile inactive')
                ->danger()
                ->send();

            return;
        }

        $assessment = Assessment::query()
            ->where('id', $assessmentId)
            ->where('is_active', true)
            ->whereHas('classGroups', fn ($q) => $q->where('class_groups.id', $this->classGroupId))
            ->first();

        if (! $assessment) {
            Notification::make()
                ->title('Assessment not found or unavailable')
                ->danger()
                ->send();

            return;
        }

        $now = now();

        if ($assessment->starts_at && $now->lt($assessment->starts_at)) {
            Notification::make()
                ->title('This assessment has not started yet')
                ->warning()
                ->send();

            return;
        }

        if ($assessment->ends_at && $now->gt($assessment->ends_at)) {
            Notification::make()
                ->title('The deadline for this assessment has passed')
                ->danger()
                ->send();

            return;
        }

        $completion = AssessmentCompletion::firstOrCreate(
            [
                'assessment_id' => $assessment->id,
                'user_id'       => auth()->id(),
            ],
            [
                'started_at'    => $now,
                'status'        => 'in_progress',
                'tab_switches'  => 0,
                'section_plays' => [],
            ]
        );

        $statusValue = $completion->status instanceof \BackedEnum
            ? $completion->status->value
            : (string) $completion->status;

        if ($statusValue === 'completed') {
            Notification::make()
                ->title('You have already completed this assessment')
                ->warning()
                ->send();

            return;
        }

        session()->put('active_assessment_id', $assessment->id);

        $this->redirect(AssessmentRoom::getUrl(), navigate: true);
    }
}