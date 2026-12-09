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

        $result = DB::transaction(function () use ($request, $assessment, $question, $userId) {
            $submission = AssessmentSubmission::where('user_id', $userId)
                ->where('assessment_question_id', $question->id)
                ->lockForUpdate()
                ->first();

            if (! $submission) {
                $submission = new AssessmentSubmission([
                    'user_id'                => $userId,
                    'assessment_question_id' => $question->id,
                    'attempts_used'          => 0,
                ]);
            }

            $maxAttempts = (int) ($question->max_attempts ?? 3);
            if ((int) $submission->attempts_used >= $maxAttempts) {
                return null;
            }

            $oldPath = $submission->recording_path;
            $path = $request->file('audio')->store("assessment-recordings/{$assessment->id}", 'public');

            $submission->recording_path = $path;
            $submission->attempts_used = (int) $submission->attempts_used + 1;
            $submission->submitted_at = now();
            $submission->save();

            if ($oldPath && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }

            return [
                'url'           => Storage::disk('public')->url($path),
                'attempts_used' => $submission->attempts_used,
            ];
        });

        if (! $result) {
            return response()->json(['message' => 'Maximum recording attempts reached.'], 422);
        }

        return response()->json($result);
    }
}
