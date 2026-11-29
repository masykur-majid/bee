<?php

namespace App\Models;

use App\Models\AssessmentQuestion;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Guarded('id')]
class AssessmentSubmission extends Model
{

    protected function casts(): array
    {
        return [
            'attempts_used' => 'integer',
            'score' => 'decimal:2',
            'submitted_at' => 'datetime',
            'graded_at' => 'datetime',
        ];
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(AssessmentQuestion::class, 'assessment_question_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getRecordingUrlAttribute(): ?string
    {
        return $this->recording_path ? asset('submissions/' . $this->recording_path) : null;
    }
}
