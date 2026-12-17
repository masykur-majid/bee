<?php

namespace App\Models;

use App\Enums\QuestionType;
use App\Models\Assessment;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Guarded('id')]
class AssessmentQuestion extends Model
{
    
    protected function casts(): array
    {
        return [
            'type' => QuestionType::class,
            'options' => 'array',
            'max_score' => 'float',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(function (AssessmentQuestion $question): void {
            if (! $question->assessment_section_id) {
                return;
            }

            $section = AssessmentSection::find($question->assessment_section_id);

            // Hapus section hanya jika itu section implicit (title === null) dan sudah tidak punya soal lagi
            if ($section && is_null($section->title) && $section->questions()->doesntExist()) {
                $section->delete();
            }
        });
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(AssessmentSection::class, 'assessment_section_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function getAudioUrlAttribute(): ?string
    {
        if (! $this->audio_path) {
            return null;
        }

        return Storage::disk('public')->url($this->audio_path);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(AssessmentSubmission::class, 'assessment_question_id', 'id');
    }

    
}
