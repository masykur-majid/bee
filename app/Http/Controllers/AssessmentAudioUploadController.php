<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\AssessmentCompletion;
use App\Models\AssessmentQuestion;
use App\Models\AssessmentSubmission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AssessmentAudioUploadController extends Controller
{
    public function __invoke(Request $request, Assessment $assessment): JsonResponse
    {
        $validated = $request->validate([
            'question_id' => ['required', 'integer'],
            'audio'       => ['required', 'file', 'max:10240'], // 10MB max; avoids strict finfo MIME rejections on mobile Opus/M4A blobs
        ]);

        $userId = auth()->id();

        $isInProgress = AssessmentCompletion::where('assessment_id', $assessment->id)
            ->where('user_id', $userId)
            ->where('status', 'in_progress')
            ->exists();

        if (! $isInProgress) {
            return response()->json(['message' => 'Assessment session is no longer active.'], 403);
        }

        $question = AssessmentQuestion::where('assessment_id', $assessment->id)
            ->where('id', $validated['question_id'])
            ->where('is_active', true)
            ->firstOrFail();

        $maxAttempts = (int) ($question->max_attempts ?? 3);

        // Pastikan baris submission sudah ada, supaya lockForUpdate benar-benar mengunci baris
        AssessmentSubmission::firstOrCreate(
            [
                'user_id'                => $userId,
                'assessment_question_id' => $question->id,
            ],
            ['attempts_used' => 0]
        );

        // Simpan file di luar transaksi, agar kunci database tidak tertahan saat menulis file
        $path = $request->file('audio')->store("assessment-recordings/{$assessment->id}", 'public');

        try {
            $result = DB::transaction(function () use ($question, $userId, $maxAttempts, $path) {
                $submission = AssessmentSubmission::where('user_id', $userId)
                    ->where('assessment_question_id', $question->id)
                    ->lockForUpdate()
                    ->first();

                if ((int) $submission->attempts_used >= $maxAttempts) {
                    return null;
                }

                $oldPath = $submission->recording_path;

                $submission->recording_path = $path;
                $submission->attempts_used = (int) $submission->attempts_used + 1;
                $submission->submitted_at = now();
                $submission->save();

                return [
                    'old_path'      => $oldPath,
                    'attempts_used' => $submission->attempts_used,
                ];
            });
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($path);
            throw $e;
        }

        if (! $result) {
            // Kesempatan habis: buang file yang terlanjur disimpan
            Storage::disk('public')->delete($path);

            return response()->json(['message' => 'Maximum recording attempts reached.'], 422);
        }

        // Hapus rekaman lama setelah transaksi selesai
        if ($result['old_path'] && Storage::disk('public')->exists($result['old_path'])) {
            Storage::disk('public')->delete($result['old_path']);
        }

        return response()->json([
            'url'           => Storage::disk('public')->url($path),
            'attempts_used' => $result['attempts_used'],
        ]);
    }
}