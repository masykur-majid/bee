<?php

namespace App\Filament\Resources\StudentArea\Pages;

use App\Enums\AssessmentStatus;
use App\Filament\Resources\StudentArea\Pages\TakeAssessment;
use App\Models\Assessment;
use App\Models\AssessmentCompletion;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Illuminate\Support\Collection;

class StudentAssessmentPage extends Page
{
    use HasPageShield;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-academic-cap';

    protected static ?string $navigationLabel = 'My Assessments';

    protected static ?string $title = 'My Assessments';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.student-assessment-page';

    public string $filter = 'all';

    public function setFilter(string $filter): void
    {
        $this->filter = $filter;
    }

    public function getAssessmentCardsProperty(): Collection
    {
        $userId = Filament::auth()->id();

        $assessments = Assessment::query()
            ->where('is_active', true)
            ->withCount('questions')
            ->withSum('questions', 'max_score')
            ->orderByRaw('CASE WHEN ends_at IS NULL THEN 1 ELSE 0 END, ends_at ASC')
            ->latest('created_at')
            ->get();

        $completions = AssessmentCompletion::query()
            ->where('user_id', $userId)
            ->whereIn('assessment_id', $assessments->pluck('id'))
            ->get()
            ->keyBy('assessment_id');

        $now = now();

        return $assessments->map(function (Assessment $assessment) use ($completions, $now) {
            /** @var AssessmentCompletion|null $completion */
            $completion = $completions->get($assessment->id);

            $isUpcoming = $assessment->starts_at && $now->lt($assessment->starts_at);
            $isExpired = $assessment->ends_at && $now->gt($assessment->ends_at);

            if ($completion && ($completion->status === AssessmentStatus::Completed || $completion->completed_at !== null)) {
                $status = 'completed';
                $statusLabel = 'Completed';
                $badgeColor = 'success';
            } elseif ($completion && $completion->status === AssessmentStatus::InProgress) {
                $deadline = $completion->started_at->copy()->addMinutes((int) ($assessment->duration_minutes ?? 60));
                if ($assessment->ends_at && $assessment->ends_at->lt($deadline)) {
                    $deadline = $assessment->ends_at;
                }

                if ($now->gte($deadline)) {
                    $status = 'completed';
                    $statusLabel = 'Time Expired';
                    $badgeColor = 'gray';
                } else {
                    $status = 'in_progress';
                    $statusLabel = 'In Progress';
                    $badgeColor = 'warning';
                }
            } elseif ($isUpcoming) {
                $status = 'upcoming';
                $statusLabel = 'Scheduled';
                $badgeColor = 'info';
            } elseif ($isExpired) {
                $status = 'expired';
                $statusLabel = 'Closed';
                $badgeColor = 'danger';
            } else {
                $status = 'available';
                $statusLabel = 'Available';
                $badgeColor = 'primary';
            }

            $isCompleted = $status === 'completed';
            $canTake = in_array($status, ['available', 'in_progress'], true);

            return [
                'id' => $assessment->id,
                'title' => $assessment->title,
                'description' => strip_tags((string) ($assessment->description ?? '')),
                'duration_minutes' => (int) ($assessment->duration_minutes ?? 60),
                'questions_count' => (int) ($assessment->questions_count ?? 0),
                'total_points' => (int) ($assessment->questions_sum_max_score ?? 0),
                'starts_at' => $assessment->starts_at?->translatedFormat('d M Y, H:i'),
                'ends_at' => $assessment->ends_at?->translatedFormat('d M Y, H:i'),
                'status' => $status,
                'status_label' => $statusLabel,
                'badge_color' => $badgeColor,
                'can_take' => $canTake,
                'is_completed' => $isCompleted,
                'score' => $completion?->total_score,
                'take_url' => $canTake ? TakeAssessment::getUrl(['record' => $assessment->id]) : null,
            ];
        })->filter(function (array $item) {
            if ($this->filter === 'all') {
                return true;
            }
            if ($this->filter === 'todo') {
                return in_array($item['status'], ['available', 'in_progress', 'upcoming'], true);
            }
            return $item['status'] === $this->filter;
        })->values();
    }
}
