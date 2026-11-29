<?php

namespace App\Filament\Resources\StudentArea\Pages;

use App\Enums\AssessmentStatus;
use App\Enums\QuestionType;
use App\Filament\Resources\StudentArea\Pages\StudentAssessmentPage;
use App\Models\Assessment;
use App\Models\AssessmentCompletion;
use App\Models\AssessmentSubmission;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\WithFileUploads;

class TakeAssessment extends Page
{
  use HasPageShield;
    use WithFileUploads;

    protected static ?string $slug = 'take-assessment';

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-pencil-square';

    protected string $view = 'filament.pages.take-assessment';

    #[Url(as: 'record')]
    public int | string | null $recordId = null;

    public ?Assessment $record = null;

    public AssessmentCompletion $completion;

    public int $currentIndex = 0;

    /** @var array<int, mixed> */
    public array $answers = [];

    /** @var array<int, int> */
    public array $attemptsUsed = [];

    /** @var array<int, string|null> */
    public array $recordingUrls = [];

    #[Locked]
    public int $remainingSeconds = 0;

    #[Locked]
    public int $violationCount = 0;

    #[Locked]
    public int $maxViolations = 3;

    public $audioBlob;

    public function mount(): void
    {
        $id = $this->recordId ?? request()->query('record');

        abort_if(blank($id), 404);

        $this->record = Assessment::query()
            ->where('is_active', true)
            ->findOrFail($id);

        $user = Auth::user();

        if ($this->record->starts_at && now()->lt($this->record->starts_at)) {
            abort(403, 'This assessment has not started yet.');
        }

        if ($this->record->ends_at && now()->gt($this->record->ends_at)) {
            abort(403, 'The deadline for this assessment has passed.');
        }

        $this->record->load(['questions' => fn ($q) => $q->orderBy('order_num')]);

        $this->completion = AssessmentCompletion::firstOrCreate(
            [
                'assessment_id' => $this->record->id,
                'user_id' => $user->id,
            ],
            [
                'started_at' => now(),
                'status' => AssessmentStatus::InProgress,
                'tab_switches' => 0,
            ]
        );

        $this->violationCount = (int) ($this->completion->tab_switches ?? 0);

        if ($this->completion->status === AssessmentStatus::Completed || $this->completion->completed_at !== null) {
            Notification::make()
                ->title('You have already completed this assessment.')
                ->warning()
                ->send();

            $this->redirect(StudentAssessmentPage::getUrl());
            return;
        }

        $this->calculateRemainingSeconds();

        if ($this->remainingSeconds <= 0) {
            $this->submitAssessment(isAutoSubmit: true);
            return;
        }

        $existingSubmissions = AssessmentSubmission::where('user_id', $user->id)
            ->whereIn('assessment_question_id', $this->record->questions->pluck('id'))
            ->get()
            ->keyBy('assessment_question_id');

        foreach ($this->record->questions as $question) {
            $sub = $existingSubmissions->get($question->id);
            $this->attemptsUsed[$question->id] = (int) ($sub?->attempts_used ?? 0);

            $typeValue = $question->type instanceof BackedEnum ? $question->type->value : (string) $question->type;
            $isAudioResponse = in_array($typeValue, [QuestionType::Audio->value, 'speaking'], true);

            if (! $sub) {
                $this->answers[$question->id] = null;
                $this->recordingUrls[$question->id] = null;
                continue;
            }

            if ($isAudioResponse) {
                $this->answers[$question->id] = $sub->recording_path;
                $this->recordingUrls[$question->id] = filled($sub->recording_path)
                    ? '/storage/' . ltrim(preg_replace('#^public/#', '', $sub->recording_path), '/')
                    : null;
            } else {
                $this->answers[$question->id] = $sub->answer;
                $this->recordingUrls[$question->id] = null;
            }
        }
    }

    protected function calculateRemainingSeconds(): void
    {
        $startedAt = Carbon::parse($this->completion->started_at ?? now());
        $deadline = $startedAt->copy()->addMinutes((int) ($this->record->duration_minutes ?? 60));

        if ($this->record->ends_at && $this->record->ends_at->lt($deadline)) {
            $deadline = $this->record->ends_at;
        }

        $this->remainingSeconds = max(0, (int) now()->diffInSeconds($deadline, false));
    }

    public function getTitle(): string
    {
        return $this->record?->title ?? 'Take Assessment';
    }

    public function goToQuestion(int $index): void
    {
        $maxIndex = max(0, $this->record->questions->count() - 1);
        $this->currentIndex = max(0, min($index, $maxIndex));
        $this->dispatch('stop-all-audio');
    }

    public function recordViolation(string $reason = 'tab_switch'): void
    {
        if ($this->completion->status === AssessmentStatus::Completed) {
            return;
        }

        $this->completion->increment('tab_switches');
        $this->violationCount = (int) $this->completion->fresh()->tab_switches;

        if ($this->violationCount >= $this->maxViolations) {
            $this->submitAssessment(
                isAutoSubmit: true,
                customMessage: 'Maximum tab-switch warnings reached. Your assessment has been submitted automatically.'
            );
        }
    }

    public function recordAttempt(int $questionId): bool
    {
        $question = $this->record->questions->firstWhere('id', $questionId);
        if (! $question) {
            return false;
        }

        $maxAttempts = (int) ($question->max_attempts ?? 3);

        $submission = AssessmentSubmission::firstOrCreate(
            [
                'user_id' => Auth::id(),
                'assessment_question_id' => $questionId,
            ],
            [
                'attempts_used' => 0,
            ]
        );

        if ($submission->attempts_used >= $maxAttempts) {
            $this->attemptsUsed[$questionId] = $submission->attempts_used;

            Notification::make()
                ->title("Maximum limit of {$maxAttempts} attempts reached.")
                ->danger()
                ->send();

            return false;
        }

        $submission->increment('attempts_used');
        $this->attemptsUsed[$questionId] = $submission->attempts_used;

        return true;
    }

    public function saveTextAnswer(int $questionId, mixed $value): void
    {
        $question = $this->record->questions->firstWhere('id', $questionId);
        if (! $question) {
            return;
        }

        $this->answers[$questionId] = $value;

        AssessmentSubmission::updateOrCreate(
            [
                'user_id' => Auth::id(),
                'assessment_question_id' => $questionId,
            ],
            [
                'answer' => $value,
                'submitted_at' => now(),
            ]
        );
    }

    public function saveRecordedAudio(int $questionId): void
    {
        if (! $this->audioBlob) {
            return;
        }

        $question = $this->record->questions->firstWhere('id', $questionId);
        if (! $question) {
            return;
        }

        if (! $this->recordAttempt($questionId)) {
            $this->audioBlob = null;
            return;
        }

        $existing = AssessmentSubmission::where('user_id', Auth::id())
            ->where('assessment_question_id', $questionId)
            ->first();

        if ($existing && filled($existing->recording_path)) {
            Storage::disk('public')->delete($existing->recording_path);
        }

        $extension = $this->audioBlob->getClientOriginalExtension() ?: 'webm';
        $filename = 'rec-' . Auth::id() . '-' . $questionId . '-' . time() . '.' . $extension;
        $path = $this->audioBlob->storePubliclyAs('student-recordings', $filename, 'public');
        $this->audioBlob = null;

        AssessmentSubmission::updateOrCreate(
            [
                'user_id' => Auth::id(),
                'assessment_question_id' => $questionId,
            ],
            [
                'recording_path' => $path,
                'submitted_at' => now(),
            ]
        );

        $this->answers[$questionId] = $path;
        $this->recordingUrls[$questionId] = '/storage/' . ltrim($path, '/');

        Notification::make()
            ->title('Audio recording saved.')
            ->success()
            ->send();
    }

    public function submitAssessment(bool $isAutoSubmit = false, ?string $customMessage = null): void
    {
        $this->completion->update([
            'status' => AssessmentStatus::Completed,
            'completed_at' => now(),
        ]);

        Notification::make()
            ->title($customMessage ?? ($isAutoSubmit
                ? 'Time is up! Your answers were submitted automatically.'
                : 'Assessment submitted successfully.'))
            ->success()
            ->send();

        $this->redirect(StudentAssessmentPage::getUrl());
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('submit')
                ->label('Submit Assessment')
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading('Confirm Submission')
                ->modalDescription('Please review your answered questions before submitting. Once submitted, your answers cannot be changed.')
                ->modalSubmitActionLabel('Yes, Submit Assessment')
                ->action(fn () => $this->submitAssessment()),
        ];
    }

    public function hydrate(): void
    {
        if (! $this->record && filled($this->recordId)) {
            $this->record = Assessment::query()
                ->where('is_active', true)
                ->with(['questions' => fn ($q) => $q->orderBy('order_num')])
                ->find($this->recordId);
        } elseif ($this->record && ! $this->record->relationLoaded('questions')) {
            $this->record->load(['questions' => fn ($q) => $q->orderBy('order_num')]);
        }
    }
}