<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class MerriamWebsterService
{
    public function lookup(string $rawWord, bool $fresh = false): ?array
    {
        $word = strtolower(trim($rawWord));
        if ($word === '') {
            return null;
        }

        $cacheKey = "mw_collegiate:{$word}";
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
        $apiKey = config('services.merriam_webster.key');
        if (blank($apiKey)) {
            return null;
        }

        try {
            $response = Http::withOptions([
                    'force_ip_resolve' => 'v4',
                    'connect_timeout' => 10,
                ])
                ->timeout(15)
                ->get("https://www.dictionaryapi.com/api/v3/references/collegiate/json/{$word}", [
                    'key' => $apiKey,
                ]);

            if (! $response->successful()) {
                return null;
            }

            $data = $response->json();

            // Jika kata tidak ditemukan, MW mengembalikan array of string (saran ejaan), bukan array object
            if (empty($data) || ! is_array($data[0] ?? null)) {
                return null;
            }

            $entry = $data[0];

            // 1. Audio URL
            $audioFilename = $entry['hwi']['prs'][0]['sound']['audio'] ?? null;
            $audioUrl = $audioFilename ? $this->buildAudioUrl($audioFilename) : null;

            // 2. Syllables / pemenggalan resmi MW (mis. "main*te*nance" -> "main·te·nance")
            $rawHw = $entry['hwi']['hw'] ?? null;
            $syllables = $rawHw ? str_replace('*', '·', $rawHw) : null;

            // 3. Part of speech (mis. "noun", "verb")
            $partOfSpeech = $entry['fl'] ?? null;

            // 4. Definisi singkat (shortdef)
            $definition = $entry['shortdef'][0] ?? null;

            // 5. Etymology / asal bahasa (bersihkan tag internal MW seperti {it}...{/it})
            $rawEtym = $entry['et'][0][1] ?? null;
            $origin = is_string($rawEtym) ? $this->cleanMwTags($rawEtym) : null;

            return [
                'audio_url' => $audioUrl,
                'syllables' => $syllables,
                'part_of_speech' => $partOfSpeech,
                'definition' => $definition,
                'origin' => $origin,
            ];
        } catch (\Throwable $e) {
            report($e);
            return null;
        }
    }

    private function buildAudioUrl(string $audio): string
    {
        if (str_starts_with($audio, 'bix')) {
            $subDir = 'bix';
        } elseif (str_starts_with($audio, 'gg')) {
            $subDir = 'gg';
        } elseif (preg_match('/^[^a-zA-Z]/', $audio)) {
            $subDir = 'number';
        } else {
            $subDir = strtolower($audio[0]);
        }

        return "https://media.merriam-webster.com/audio/prons/en/us/mp3/{$subDir}/{$audio}.mp3";
    }

    private function cleanMwTags(string $text): string
    {
        // Hapus tag formatting bawaan Merriam-Webster seperti {it}, {/it}, {bc}, dll.
        $cleaned = preg_replace('/\{[^}]+\}/', '', $text);
        return trim(preg_replace('/\s+/', ' ', $cleaned));
    }
}