<?php

namespace App\Http\Controllers;

use App\Models\WordBench;
use App\Services\WiktionaryAudioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SpellingController extends Controller
{
    public function index()
    {
        return view('wordbench');
    }

    public function words(Request $request): JsonResponse
    {
        $query = WordBench::query();

        if ($request->filled('difficulty') && $request->difficulty !== 'all') {
            $query->where('difficulty', $request->difficulty);
        }

        $words = $query->inRandomOrder()->limit(5)->get();

        // Store per-word start timestamps in session if needed for server-side verification
        foreach ($words as $word) {
            session(["word_served_{$word->id}" => now()->timestamp]);
        }

        return response()->json($words);
    }

    public function store(Request $request, WiktionaryAudioService $wiktionary): JsonResponse
    {
        $validated = $request->validate([
            'term' => 'required|string|max:100|unique:word_benches,term',
            'difficulty' => 'required|in:beginner,intermediate,advanced',
            'part_of_speech' => 'nullable|string|max:50',
            'definition' => 'required|string|max:500',
            'example_sentence' => 'required|string|max:500',
        ]);

        $validated['term'] = strtolower(trim($validated['term']));
        $validated['audio_url'] = $wiktionary->fetchAudioUrl($validated['term']);

        $word = WordBench::create($validated);

        return response()->json($word, 201);
    }
}
