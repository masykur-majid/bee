<?php

namespace App\Console\Commands;

use App\Models\WordBench;
use App\Services\MerriamWebsterService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FetchWordAudio extends Command
{
    protected $signature = 'words:fetch-audio
                            {--limit=100 : Maksimal kata per eksekusi (aman untuk shared hosting)}
                            {--force : Unduh ulang meski file lokal sudah ada}';

    protected $description = 'Fetch word metadata and download MP3 audio from Merriam-Webster';

    public function handle(MerriamWebsterService $mw): int
    {
        $limit = (int) $this->option('limit');
        $fresh = (bool) $this->option('force');

        $terms = WordBench::query()
            ->when(! $fresh, fn ($q) => $q->whereNull('audio_path'))
            ->limit($limit)
            ->get();

        if ($terms->isEmpty()) {
            $this->info('Semua kata sudah memiliki file audio lokal.');
            return self::SUCCESS;
        }

        $downloadedCount = 0;

        $this->withProgressBar($terms, function (WordBench $term) use ($mw, $fresh, &$downloadedCount) {
            $mwData = $mw->lookup($term->word, $fresh);

            if (! $mwData) {
                usleep(200000);
                return;
            }

            $audioUrl = $mwData['audio_url'] ?? $term->audio_url;

            $term->fill([
                'audio_url' => $audioUrl,
                'part_of_speech' => $term->part_of_speech ?: ($mwData['part_of_speech'] ?? null),
                'definition' => $term->definition ?: ($mwData['definition'] ?? null),
                'syllables' => $term->syllables ?: ($mwData['syllables'] ?? null),
                'origin' => $term->origin ?: ($mwData['origin'] ?? null),
                'example_sentence' => $term->example_sentence ?: ($mwData['example_sentence'] ?? null),
            ]);

            if (filled($audioUrl)) {
                $localFilename = $this->downloadAudioToDisk($term->word, $audioUrl);
                if ($localFilename) {
                    $term->audio_path = $localFilename;
                    $downloadedCount++;
                }
            }

            $term->save();

            usleep(250000); // Jeda 250ms agar aman dari rate limit & beban CPU
        });

        $this->newLine(2);
        $this->info("Selesai memproses {$terms->count()} kata ({$downloadedCount} audio berhasil disimpan).");

        return self::SUCCESS;
    }

    private function downloadAudioToDisk(string $word, string $url): ?string
    {
        try {
            $response = Http::withHeaders([
                    'User-Agent' => 'WordBenchBot/1.0',
                ])
                ->withOptions([
                    'force_ip_resolve' => 'v4',
                    'connect_timeout' => 10,
                ])
                ->timeout(15)
                ->get($url);

            if (! $response->successful() || empty($response->body())) {
                return null;
            }

            $ext = pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'mp3';
            $filename = Str::slug($word) . '.' . strtolower($ext);

            Storage::disk('audio')->put($filename, $response->body());

            return $filename;
        } catch (\Throwable $e) {
            report($e);
            return null;
        }
    }
}