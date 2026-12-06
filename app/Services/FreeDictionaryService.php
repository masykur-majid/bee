<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class FreeDictionaryService
{
    public function lookup(string $rawWord, bool $fresh = false): ?array
    {
        $word = strtolower(trim($rawWord));
        if ($word === '') {
            return null;
        }

        $cacheKey = "free_dict:{$word}";
        if ($fresh) {
            Cache::forget($cacheKey);
        }

        $cached = Cache::remember($cacheKey, now()->addDays(30), function () use ($word) {
            return $this->queryApi($word) ?? 'NONE';
        });

        return $cached === 'NONE' ? null : $cached;
    }

    private function queryApi(string $word): ?array
    {
        try {
            $response = Http::withOptions([
                    'force_ip_resolve' => 'v4',
                    'connect_timeout' => 10,
                ])
                ->timeout(15)
                ->get("https://api.dictionaryapi.dev/api/v2/entries/en/" . urlencode($word));

            if (! $response->successful()) {
                return null;
            }

            $data = $response->json();
            $entry = $data[0] ?? null;

            if (! is_array($entry)) {
                return null;
            }

            // 1. Pick the first non-empty audio URL from phonetics[]
            $audioUrl = null;
            foreach ($entry['phonetics'] ?? [] as $phonetic) {
                if (! empty($phonetic['audio'])) {
                    $audioUrl = $phonetic['audio'];
                    // Prefer US pronunciation if available
                    if (str_contains($audioUrl, '-us.mp3')) {
                        break;
                    }
                }
            }

            if (str_starts_with($audioUrl, '//')) {
                $audioUrl = 'https:' . $audioUrl;
            }

            // 2. Part of speech, definition, and example sentence
            $firstMeaning = $entry['meanings'][0] ?? [];
            $partOfSpeech = $firstMeaning['partOfSpeech'] ?? null;
            $firstDef = $firstMeaning['definitions'][0] ?? [];
            $definition = $firstDef['definition'] ?? null;
            $exampleSentence = $firstDef['example'] ?? null;

            return [
                'audio_url' => $audioUrl,
                'syllables' => $entry['phonetic'] ?? null, // IPA phonetic transcription
                'part_of_speech' => $partOfSpeech,
                'definition' => $definition,
                'example_sentence' => $exampleSentence,
                'origin' => $entry['origin'] ?? null,
            ];
        } catch (\Throwable $e) {
            report($e);
            return null;
        }
    }
}