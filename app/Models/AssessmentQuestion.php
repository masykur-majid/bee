<?php

namespace App\Models;

use App\Enums\QuestionType;
use App\Models\Assessment;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Guarded('id')]
class AssessmentQuestion extends Model
{

    protected static function booted(): void
    {
        static::creating(function (AssessmentQuestion $question): void {
            if (blank($question->assessment_id) && filled($question->assessment_section_id)) {
                $question->assessment_id = AssessmentSection::whereKey($question->assessment_section_id)
                    ->value('assessment_id');
            }
        });
    }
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

    public function section(): BelongsTo
    {
        return $this->belongsTo(AssessmentSection::class, 'assessment_section_id');
    }


    public function getAudioUrlAttribute(): ?string
    {
        if (! $this->audio_path) {
            return null;
        }

        return Storage::disk('public')->url($this->audio_path);
    }

    
}
