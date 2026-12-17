<?php

namespace App\Models;

use App\Models\Assessment;
use App\Models\AssessmentQuestion;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Guarded('id')]
class AssessmentSection extends Model
{
    protected $casts = [
        'max_plays' => 'integer',
        'order_num' => 'integer',
    ];

    protected $appends = ['audio_url'];

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(AssessmentQuestion::class)->orderBy('order_num');
    }

    public function activeQuestions(): HasMany
    {
        return $this->hasMany(AssessmentQuestion::class)
            ->where('is_active', true)
            ->orderBy('order_num');
    }

    public function getAudioUrlAttribute(): ?string
    {
        if (! $this->audio_path) {
            return null;
        }

        if (! \Illuminate\Support\Facades\Storage::disk('public')->exists($this->audio_path)) {
            return null;
        }

        return asset('storage/' . ltrim($this->audio_path, '/'));
    }

    
}
