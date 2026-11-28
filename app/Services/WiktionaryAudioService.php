<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class WiktionaryAudioService
{
    private const HEADERS = [
        'User-Agent' => 'teasproject/1.0 (https://example.com; contact@example.com)',
        'Accept-Encoding' => 'gzip',
    ];

    public function fetchAudioUrl(string $word, bool $fresh = false): ?string
    {
        $word = strtolower(trim($word));
        if ($word === '') {
            return null;
        }

        $cacheKey = "wiktionary_audio:{$word}";

        if ($fresh) {
            Cache::forget($cacheKey);
        }

        $cached = Cache::remember($cacheKey, now()->addDays(30), function () use ($word) {
            $url = $this->queryWikimedia($word);
            return $url ?? 'NONE';
        });

        return $cached === 'NONE' ? null : $cached;
    }

    private function queryWikimedia(string $word): ?string
    {
        // Step 1: Fetch raw wikitext from English Wiktionary
        $wikiResponse = $this->politeGet('https://en.wiktionary.org/w/api.php', [
            'action' => 'parse',
            'page' => $word,
            'prop' => 'wikitext',
            'format' => 'json',
        ]);

        if (! $wikiResponse || ! $wikiResponse->successful()) {
            return null;
        }

        $wikitext = $wikiResponse->json('parse.wikitext')['*'] ?? null;
        if (! is_string($wikitext) || ! preg_match_all('/\{\{audio\|en\|([^|\}]+)/i', $wikitext, $matches)) {
            return null;
        }

        $filenames = array_map('trim', $matches[1]);
        $chosenFile = $this->pickBestAccent($filenames);

        // Step 2: Resolve the direct file URL from Wikimedia Commons
        $commonsResponse = $this->politeGet('https://commons.wikimedia.org/w/api.php', [
            'action' => 'query',
            'titles' => 'File:' . $chosenFile,
            'prop' => 'imageinfo',
            'iiprop' => 'url',
            'format' => 'json',
        ]);

        if (! $commonsResponse || ! $commonsResponse->successful()) {
            return null;
        }

        $pages = $commonsResponse->json('query.pages', []);
        $firstPage = reset($pages);

        return $firstPage['imageinfo'][0]['url'] ?? null;
    }

    private function pickBestAccent(array $filenames): string
    {
        $priorities = [
            '/^En-us-/i',
            '/^En-uk-/i',
            '/^En-au-/i',
            '/^En-(ca|nz)-/i',
            '/^LL-Q1860/i', // Lingua Libre English recordings
        ];

        foreach ($priorities as $pattern) {
            foreach ($filenames as $file) {
                if (preg_match($pattern, $file)) {
                    return $file;
                }
            }
        }

        return $filenames[0];
    }

    private function politeGet(string $url, array $params): ?Response
    {
        try {
            $response = Http::withHeaders(self::HEADERS)
                ->withOptions([
                    'force_ip_resolve' => 'v4',
                    'connect_timeout' => 10,
                ])
                ->timeout(15)
                ->get($url, $params);

            if ($response->status() === 429) {
                $retryAfter = (int) ($response->header('Retry-After') ?: 5);
                sleep(min($retryAfter, 15));

                $response = Http::withHeaders(self::HEADERS)
                    ->withOptions([
                        'force_ip_resolve' => 'v4',
                        'connect_timeout' => 10,
                    ])
                    ->timeout(15)
                    ->get($url, $params);
            }

            return $response;
        } catch (\Throwable $e) {
            report($e);
            return null;
        }
    }
}
