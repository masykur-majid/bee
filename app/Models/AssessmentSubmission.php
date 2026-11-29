<?php

namespace App\Models;

use App\Models\AssessmentQuestion;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentSubmission extends Model
{
    protected $fillable = [
        'user_id', 'assessment_question_id', 'attempts_used',
        'selected_option', 'recording_path', 'score',
        'teacher_feedback', 'submitted_at',
    ];

    protected $casts = ['submitted_at' => 'datetime'];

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
