<?php

namespace App\Filament\Resources\StudentArea\Pages;

use App\Enums\AssessmentStatus;
use App\Enums\QuestionType;
use App\Filament\Resources\StudentArea\Pages\AssessmentLobby;
use App\Models\Assessment;
use App\Models\AssessmentCompletion;
use App\Models\AssessmentSubmission;
use App\Models\Student;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\WithFileUploads;

class AssessmentRoom extends Page
{
    use HasPageShield;
    use WithFileUploads;

    protected static ?string $slug = 'assessment-room';

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-pencil-square';

    protected string $view = 'filament.pages.assessment-room';

    #[Url(as: 'record')]
    #[Locked]
    public int | string | null $recordId = null;

    #[Locked]
    public ?int $studentId = null;

    #[Locked]
    public ?int $classGroupId = null;

    public ?Assessment $record = null;

    public ?AssessmentCompletion $completion = null;

    public int $currentIndex = 0;

    /** @var array<int, mixed> */
    public array $answers = [];

    /** @var array<int, int> */
    #[Locked]
    public array $attemptsUsed = [];

    /** @var array<int, string|null> */
    public array $recordingUrls = [];

    #[Locked]
    public int $remainingSeconds = 0;

    #[Locked]
    public int $violationCount = 0;

    #[Locked]
    public int $maxViolations = 4;

    /** @var array<int, mixed> */
    public array $audioBlobs = [];

    public static function canAccess(): bool
    {
        $user = Auth::user();
        
        // if (app()->isLocal()) return true;

        return $user ? $user->can(static::getPagePermission()) : false;

        
    }

    public function booted(): void
    {
        abort_unless(static::canAccess(), 403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
    }

    public function mount(): void
    {
        // if (app()->isLocal() && ! auth()->user()?->student) {
        //     auth()->loginUsingId(3);
        // }

        $id = $this->recordId ?? request()->query('record');
        abort_if(blank($id), 404);

        $user = Auth::user();

        $student = Student::query()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->first();

        abort_if(! $student || ! $student->class_group_id, 403, 'Inactive student profile or missing class assignment.');

        $this->studentId = $student->id;
        $this->classGroupId = $student->class_group_id;
        $this->recordId = (int) $id;

        $this->record = $this->loadAuthorizedAssessment($this->recordId, $this->classGroupId);
        abort_if(! $this->record, 403, 'You are not authorized to enter this assessment room.');

        if ($this->record->starts_at && now()->lt($this->record->starts_at)) {
            abort(403, 'This assessment has not started yet.');
        }

        if ($this->record->ends_at && now()->gt($this->record->ends_at)) {
            abort(403, 'The deadline for this assessment has passed.');
        }

        $this->completion = AssessmentCompletion::createOrFirst(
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

        if ($this->isAssessmentClosed()) {
            Notification::make()
                ->title('You have already completed this assessment.')
                ->warning()
                ->send();

            $this->redirect(AssessmentLobby::getUrl());
            return;
        }

        $this->calculateRemainingSeconds();

        if ($this->remainingSeconds <= 0) {
            $this->submitAssessment(isAutoSubmit: true, status: AssessmentStatus::AutoSubmitted);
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

    public function hydrate(): void
    {
        if (! $this->record && filled($this->recordId) && filled($this->classGroupId)) {
            $this->record = $this->loadAuthorizedAssessment((int) $this->recordId, (int) $this->classGroupId);
        } elseif ($this->record && ! $this->record->relationLoaded('questions')) {
            $this->record->load([
                'questions' => fn ($q) => $q->select([
                    'id', 'assessment_id', 'type', 'order_num', 'prompt',
                    'audio_path', 'options', 'max_attempts', 'max_duration_seconds', 'max_score',
                ])->orderBy('order_num'),
            ]);
        }
    }

    protected function loadAuthorizedAssessment(int $assessmentId, int $classGroupId): ?Assessment
    {
        return Assessment::query()
            ->where('id', $assessmentId)
            ->where('is_active', true)
            ->whereHas('classGroups', fn ($q) => $q->where('class_groups.id', $classGroupId))
            ->with([
                'questions' => fn ($q) => $q->select([
                    'id',
                    'assessment_id',
                    'type',
                    'order_num',
                    'prompt',
                    'audio_path',
                    'options',
                    'max_attempts',
                    'max_duration_seconds',
                    'max_score',
                ])->orderBy('order_num'),
            ])
            ->first();
    }

    protected function isAssessmentClosed(): bool
    {
        if (! $this->completion) {
            return true;
        }

        return AssessmentCompletion::where('id', $this->completion->id)
            ->where(function ($query) {
                $query->whereIn('status', [
                    AssessmentStatus::Completed,
                    AssessmentStatus::AutoSubmitted,
                ])->orWhereNotNull('completed_at');
            })
            ->exists();
    }

    protected function calculateRemainingSeconds(): void
    {
        if (! $this->record || ! $this->completion) {
            return;
        }

        $startedAt = Carbon::parse($this->completion->started_at ?? now());
        $deadline = $startedAt->copy()->addMinutes((int) ($this->record->duration_minutes ?? 60));

        if ($this->record->ends_at && $this->record->ends_at->lt($deadline)) {
            $deadline = $this->record->ends_at;
        }

        $this->remainingSeconds = max(0, (int) now()->diffInSeconds($deadline, false));
    }

    public function getTitle(): string
    {
        return $this->record?->title ?? 'Assessment Room';
    }

    public function goToQuestion(int $index): void
    {
        if (! $this->record) {
            return;
        }

        $maxIndex = max(0, $this->record->questions->count() - 1);
        $this->currentIndex = max(0, min($index, $maxIndex));
        $this->dispatch('stop-all-audio');
    }

    public function recordViolation(string $reason = 'tab_switch'): void
    {
        if ($this->isAssessmentClosed()) {
            return;
        }

        $updated = AssessmentCompletion::where('id', $this->completion->id)
            ->whereNull('completed_at')
            ->increment('tab_switches');

        if ($updated === 0) {
            return;
        }

        $this->violationCount = (int) AssessmentCompletion::where('id', $this->completion->id)
            ->value('tab_switches');

        if ($this->violationCount >= $this->maxViolations) {
            $this->submitAssessment(
                isAutoSubmit: true,
                status: AssessmentStatus::AutoSubmitted,
                customMessage: 'Maximum tab-switch warnings reached. Your assessment has been submitted automatically.'
            );
        }
    }

    public function recordAttempt(int $questionId): bool
    {
        if ($this->isAssessmentClosed()) {
            return false;
        }

        $question = $this->record?->questions->firstWhere('id', $questionId);
        if (! $question) {
            return false;
        }

        $maxAttempts = (int) ($question->max_attempts ?? 3);

        $submission = AssessmentSubmission::createOrFirst(
            [
                'user_id' => Auth::id(),
                'assessment_question_id' => $questionId,
            ],
            [
                'attempts_used' => 0,
            ]
        );

        $affected = AssessmentSubmission::where('id', $submission->id)
            ->where('attempts_used', '<', $maxAttempts)
            ->increment('attempts_used');

        $currentAttempts = (int) AssessmentSubmission::where('id', $submission->id)
            ->value('attempts_used');

        $this->attemptsUsed[$questionId] = $currentAttempts;

        if ($affected === 0) {
            Notification::make()
                ->title("Maximum limit of {$maxAttempts} attempts reached.")
                ->danger()
                ->send();

            return false;
        }

        return true;
    }

    public function saveTextAnswer(int $questionId, mixed $value): void
    {
        if ($this->isAssessmentClosed()) {
            return;
        }

        $question = $this->record?->questions->firstWhere('id', $questionId);
        if (! $question) {
            return;
        }

        $this->answers[$questionId] = $value;

        // 100% Atomic UPSERT (INSERT ... ON CONFLICT DO UPDATE) di PostgreSQL
        AssessmentSubmission::upsert(
            [
                [
                    'user_id' => Auth::id(),
                    'assessment_question_id' => $questionId,
                    'answer' => is_scalar($value) || is_null($value) ? $value : json_encode($value),
                    'submitted_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ],
            ['user_id', 'assessment_question_id'], // Kolom unique key
            ['answer', 'submitted_at', 'updated_at'] // Kolom yang di-update jika bentrok
        );
    }

    public function saveRecordedAudio(int $questionId): void
    {
        $blob = $this->audioBlobs[$questionId] ?? null;
        if (! $blob) {
            return;
        }

        if ($this->isAssessmentClosed()) {
            unset($this->audioBlobs[$questionId]);
            return;
        }

        $question = $this->record?->questions->firstWhere('id', $questionId);
        if (! $question) {
            unset($this->audioBlobs[$questionId]);
            return;
        }

        // 1. Kunci jatah attempt secara atomic terlebih dahulu
        if (! $this->recordAttempt($questionId)) {
            unset($this->audioBlobs[$questionId]);
            return;
        }

        $oldPath = AssessmentSubmission::where('user_id', Auth::id())
            ->where('assessment_question_id', $questionId)
            ->value('recording_path');

        // 2. Simpan file baru dengan nama unik (tambahkan Str::random) agar tidak pernah menimpa file paralel
        $extension = $blob->getClientOriginalExtension() ?: 'webm';
        $filename = 'rec-' . Auth::id() . '-' . $questionId . '-' . now()->timestamp . '-' . \Illuminate\Support\Str::random(6) . '.' . $extension;
        $path = $blob->storePubliclyAs('student-recordings', $filename, 'public');
        unset($this->audioBlobs[$questionId]);

        // 3. Atomic UPSERT ke PostgreSQL
        AssessmentSubmission::upsert(
            [
                [
                    'user_id' => Auth::id(),
                    'assessment_question_id' => $questionId,
                    'recording_path' => $path,
                    'submitted_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ],
            ['user_id', 'assessment_question_id'],
            ['recording_path', 'submitted_at', 'updated_at']
        );

        // 4. Hapus file lama hanya setelah path baru sah tersimpan di DB
        if (filled($oldPath) && $oldPath !== $path) {
            Storage::disk('public')->delete($oldPath);
        }

        $this->answers[$questionId] = $path;
        $this->recordingUrls[$questionId] = '/storage/' . ltrim($path, '/');

        Notification::make()
            ->title('Audio recording saved.')
            ->success()
            ->send();
    }

    public function submitAssessment(
        bool $isAutoSubmit = false,
        ?AssessmentStatus $status = null,
        ?string $customMessage = null
    ): void {
        if (! $this->completion) {
            return;
        }

        $finalStatus = $status ?? ($isAutoSubmit ? AssessmentStatus::AutoSubmitted : AssessmentStatus::Completed);

        $updated = AssessmentCompletion::where('id', $this->completion->id)
            ->whereNull('completed_at')
            ->whereNotIn('status', [
                AssessmentStatus::Completed,
                AssessmentStatus::AutoSubmitted,
            ])
            ->update([
                'status' => $finalStatus,
                'completed_at' => now(),
            ]);

        if ($updated === 0) {
            $this->redirect(AssessmentLobby::getUrl());
            return;
        }

        Notification::make()
            ->title($customMessage ?? ($isAutoSubmit
                ? 'Time is up! Your answers were submitted automatically.'
                : 'Assessment submitted successfully.'))
            ->success()
            ->send();

        $this->redirect(AssessmentLobby::getUrl());
    }

    public function updatedAnswers(mixed $value, string $key): void
    {
        $questionId = (int) $key;
        $isValidQuestion = $this->record?->questions->contains('id', $questionId) ?? false;

        if (! $isValidQuestion || $this->isAssessmentClosed()) {
            unset($this->answers[$key]);
        }
    }

    #[Computed]
    public function hasAudioQuestions(): bool
    {
        return $this->record?->questions
            ->contains(fn ($q) => $q->type === QuestionType::Audio) ?? false;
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
}