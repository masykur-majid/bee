<?php

namespace App\Models;

use App\Enums\AssessmentStatus;
use App\Models\Assessment;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Guarded('id')]
class AssessmentCompletion extends Model
{
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'status' => AssessmentStatus::class,
        ];
    }   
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
}
