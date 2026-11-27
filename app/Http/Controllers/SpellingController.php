<?php

namespace App\Http\Controllers;

use App\Models\Spellword;
use App\Services\WiktionaryAudioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SpellingController extends Controller
{
     public function index()
    {
        return view('spelling');
    }

    public function words(Request $request): JsonResponse
    {
        $query = Spellword::query();

        if ($request->filled('difficulty') && $request->difficulty !== 'all') {
            $query->where('difficulty', $request->difficulty);
        }

        $words = $query->inRandomOrder()->limit(10)->get();

        // Store per-word start timestamps in session if needed for server-side verification
        foreach ($words as $word) {
            session(["word_served_{$word->id}" => now()->timestamp]);
        }

        return response()->json($words);
    }

    public function store(Request $request, WiktionaryAudioService $wiktionary): JsonResponse
    {
        $validated = $request->validate([
            'term' => 'required|string|max:100|unique:spellwords,term',
            'difficulty' => 'required|in:beginner,intermediate,advanced',
            'part_of_speech' => 'nullable|string|max:50',
            'definition' => 'required|string|max:500',
            'example_sentence' => 'required|string|max:500',
        ]);

        $validated['term'] = strtolower(trim($validated['term']));
        $validated['audio_url'] = $wiktionary->fetchAudioUrl($validated['term']);

        $word = Spellword::create($validated);

        return response()->json($word, 201);
    }
}
