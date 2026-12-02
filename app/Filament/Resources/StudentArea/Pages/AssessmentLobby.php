<?php

namespace App\Filament\Resources\StudentArea\Pages;

use App\Enums\AssessmentStatus;
use App\Models\Assessment;
use App\Models\AssessmentCompletion;
use App\Models\Student;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;

class AssessmentLobby extends Page
{
    use HasPageShield;

    protected static ?string $slug = 'assessment-lobby';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::RocketLaunch;

    protected static ?string $navigationLabel = 'Assessment Lobby';

    protected static ?string $title = 'Assessment Lobby';

    protected string $view = 'filament.pages.assessment-lobby';

    #[Locked]
    public ?int $studentId = null;

    #[Locked]
    public ?int $classGroupId = null;

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user ? $user->can(static::getPagePermission()) : false;
    }

    public function booted(): void
    {
        abort_unless(static::canAccess(), 403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
    }
    
    public function mount(): void
    {
        $student = Student::query()
            ->where('user_id', Auth::id())
            ->where('status', 'active')
            ->first();

        $this->studentId = $student?->id;
        $this->classGroupId = $student?->class_group_id;
    }

    #[Computed]
    public function assessments(): Collection
    {
        if (! $this->studentId || ! $this->classGroupId) {
            return collect();
        }

        $userId = Auth::id();

        return Assessment::query()
            ->select([
                'id',
                'title',
                'description',
                'school_subject',
                'duration_minutes',
                'starts_at',
                'ends_at',
                'is_active',
            ])
            ->where('is_active', true)
            ->whereHas('classGroups', fn ($q) => $q->where('class_groups.id', $this->classGroupId))
            ->with([
                'completions' => fn ($q) => $q->where('user_id', $userId),
            ])
            ->withCount('questions')
            ->orderByRaw('CASE WHEN starts_at IS NULL THEN 1 ELSE 0 END, starts_at ASC')
            ->get()
            ->map(function (Assessment $assessment) {
                $completion = $assessment->completions->first();
                $isCompleted = $this->isCompletionClosed($completion);

                $now = now();
                $isUpcoming = $assessment->starts_at && $now->lt($assessment->starts_at);
                $isExpired = $assessment->ends_at && $now->gt($assessment->ends_at) && ! $isCompleted;
                $isInProgress = ! $isCompleted && $completion !== null;

                $assessment->setAttribute('student_completion', $completion);
                $assessment->setAttribute('is_completed', $isCompleted);
                $assessment->setAttribute('is_upcoming', $isUpcoming);
                $assessment->setAttribute('is_expired', $isExpired);
                $assessment->setAttribute('is_in_progress', $isInProgress);
                $assessment->setAttribute('can_enter', ! $isCompleted && ! $isUpcoming && ! $isExpired);

                return $assessment;
            });
    }

    public function enterAssessmentRoom(int $assessmentId): void
    {
        $user = Auth::user();

        if (! $this->studentId || ! $this->classGroupId) {
            Notification::make()
                ->title('Your student profile or class assignment is inactive.')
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
                ->title('You are not authorized to enter this assessment room.')
                ->danger()
                ->send();

            return;
        }

        if ($assessment->starts_at && now()->lt($assessment->starts_at)) {
            Notification::make()
                ->title('This assessment has not started yet.')
                ->warning()
                ->send();

            return;
        }

        if ($assessment->ends_at && now()->gt($assessment->ends_at)) {
            Notification::make()
                ->title('The deadline for this assessment has passed.')
                ->danger()
                ->send();

            return;
        }

        $completion = AssessmentCompletion::createOrFirst(
            [
                'assessment_id' => $assessment->id,
                'user_id' => $user->id,
            ],
            [
                'started_at' => now(),
                'status' => AssessmentStatus::InProgress,
                'tab_switches' => 0,
            ]
        );

        if ($this->isCompletionClosed($completion)) {
            Notification::make()
                ->title('You have already completed this assessment.')
                ->warning()
                ->send();

            return;
        }

        $this->redirect(AssessmentRoom::getUrl(['record' => $assessment->id]));
    }

    protected function isCompletionClosed(?AssessmentCompletion $completion): bool
    {
        if (! $completion) {
            return false;
        }

        return in_array($completion->status, [
            AssessmentStatus::Completed,
            AssessmentStatus::AutoSubmitted,
        ], true) || $completion->completed_at !== null;
    }
}