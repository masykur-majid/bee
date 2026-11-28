<?php

namespace Database\Seeders;

use App\Models\WordBench;
use App\Services\WiktionaryAudioService;
use Illuminate\Database\Seeder;

class WordBenchSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(WiktionaryAudioService $wiktionary): void
    {
        $words = [
            [
                'word' => 'rhythm',
                'difficulty' => 'beginner',
                'part_of_speech' => 'noun',
                'definition' => 'A strong, regular, repeated pattern of movement or sound.',
                'example_sentence' => 'The drummers kept a steady rhythm throughout the performance.',
            ],
            [
                'word' => 'definitely',
                'difficulty' => 'beginner',
                'part_of_speech' => 'adverb',
                'definition' => 'Without doubt; clearly and certainly.',
                'example_sentence' => 'We will definitely visit the museum tomorrow afternoon.',
            ],
            [
                'word' => 'separate',
                'difficulty' => 'beginner',
                'part_of_speech' => 'adjective',
                'definition' => 'Forming or viewed as a unit apart or by itself.',
                'example_sentence' => 'Please keep raw meat in a separate container in the fridge.',
            ],
            [
                'word' => 'accommodate',
                'difficulty' => 'intermediate',
                'part_of_speech' => 'verb',
                'definition' => 'To provide lodging or sufficient space for someone.',
                'example_sentence' => 'The new conference hall can accommodate up to five hundred guests.',
            ],
            [
                'word' => 'maintenance',
                'difficulty' => 'intermediate',
                'part_of_speech' => 'noun',
                'definition' => 'The process of preserving a condition or situation.',
                'example_sentence' => 'Regular maintenance keeps the server running smoothly.',
            ],
            [
                'word' => 'occurrence',
                'difficulty' => 'intermediate',
                'part_of_speech' => 'noun',
                'definition' => 'An incident or event that happens.',
                'example_sentence' => 'Rainbows are a rare occurrence during the dry season.',
            ],
            [
                'word' => 'conscientious',
                'difficulty' => 'advanced',
                'part_of_speech' => 'adjective',
                'definition' => 'Wishing to do one’s work or duty well and thoroughly.',
                'example_sentence' => 'She is a conscientious student who double-checks every citation.',
            ],
            [
                'word' => 'entrepreneur',
                'difficulty' => 'advanced',
                'part_of_speech' => 'noun',
                'definition' => 'A person who sets up a business taking on financial risks in the hope of profit.',
                'example_sentence' => 'The young entrepreneur pitched her software startup to investors.',
            ],
        ];

        foreach ($words as $wordData) {
            $wordData['audio_url'] = $wiktionary->fetchAudioUrl($wordData['word']);
            WordBench::updateOrCreate(['word' => $wordData['word']], $wordData);
            usleep(200000); // 200ms polite pause between Wikimedia API lookups
        }
    }
}
