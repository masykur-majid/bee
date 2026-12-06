<?php

namespace App\Models;

use App\Enums\AssessmentStatus;
use App\Models\Assessment;
use App\Models\AssessmentQuestion;
use App\Models\AssessmentSubmission;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

#[Guarded('id')]
class AssessmentCompletion extends Model
{
    protected $casts = [
        'started_at'    => 'datetime',
        'completed_at'  => 'datetime',
        'tab_switches'  => 'integer',
        'section_plays' => 'array',
        'final_score'   => 'decimal:2',
    ]; 

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Helper praktis untuk mengecek apakah user sudah menyelesaikan kuis tertentu.
     */
    public static function isCompletedBy(int $assessmentId, int $userId): bool
    {
        return static::where('assessment_id', $assessmentId)
            ->where('user_id', $userId)
            ->whereNotNull('completed_at')
            ->exists();
    }

    public function getSectionPlaysCount(int $sectionId): int
    {
        return (int) (($this->section_plays ?? [])[(string) $sectionId] ?? 0);
    }

    public function incrementSectionPlay(int $sectionId, ?int $maxPlays = null): array
    {
        $plays =$this->section_plays ?? [];
        $key = (string)$sectionId;
        $current = (int) ($plays[$key] ?? 0);

        if ($maxPlays !== null && $current >=$maxPlays) {
            return [
                'allowed' => false,
                'used'    => $current,
            ];
        }

        $plays[$key] =$current + 1;
        $this->update(['section_plays' =>$plays]);

        return [
            'allowed' => true,
            'used'    => $plays[$key],
        ];
    }

    public function resetForStudent(bool $deleteSession = true): void
    {
       DB::transaction(function () use ($deleteSession) {
            $questionIds = AssessmentQuestion::where('assessment_id', $this->assessment_id)
                ->pluck('id');

            $submissions = AssessmentSubmission::where('user_id', $this->user_id)
                ->whereIn('assessment_question_id', $questionIds)
                ->get();

            foreach ($submissions as $submission) {
                if ($submission->recording_path && Storage::disk('public')->exists($submission->recording_path)) {
                    Storage::disk('public')->delete($submission->recording_path);
                }
            }

            AssessmentSubmission::where('user_id', $this->user_id)
                ->whereIn('assessment_question_id', $questionIds)
                ->delete();

            if ($deleteSession) {
                $this->delete();
            } else {
                $this->update([
                    'status'        => 'in_progress',
                    'started_at'    => now(),
                    'completed_at'  => null,
                    'tab_switches'  => 0,
                    'section_plays' => [],
                    'final_score'   => null,
                ]);
            }
        });
    }
}