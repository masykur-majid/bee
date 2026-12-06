<?php

namespace App\Models;

use App\Services\WiktionaryAudioService;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

#[Guarded('id')]
class WordBench extends Model
{
   

    protected $appends = ['playable_audio_url'];

    public function getPlayableAudioUrlAttribute(): ?string
    {
        if ($this->audio_path && Storage::disk('audio')->exists($this->audio_path)) {
            return asset('audio/' . $this->audio_path);
        }

        return null;
    }

    
}

