<?php

namespace App\Models;

use App\Enums\QuestionType;
use App\Models\Assessment;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Guarded('id')]
class AssessmentQuestion extends Model
{
    // protected $hidden = [
    //     'correct_answer',
    // ];
    
    protected function casts(): array
    {
        return [
            'type' => QuestionType::class,
            'options' => 'array',
            'max_score' => 'float',
        ];
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function getAudioUrlAttribute(): ?string
    {
        return $this->audio_path ? asset('audio_test/' . $this->audio_path) : null;
    }
}
