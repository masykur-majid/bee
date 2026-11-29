<?php

namespace App\Http\Controllers;

use App\Enums\AssessmentStatus;
use App\Models\Assessment;
use App\Models\AssessmentCompletion;
use App\Models\AssessmentQuestion;
use App\Models\AssessmentSubmission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssessmentController extends Controller
{
    /**
     * Menampilkan halaman pengerjaan kuis (assessments.show).
     */
    public function show(Assessment $assessment): View|RedirectResponse
    {
        //catat dulu jam berapa dia lihat isi paket soal
        $this->startTakingAssessment($assessment);

        $user = auth()->user();
        $isAdmin = $user->hasRole(['super_admin', 'admin']);

        if (! $isAdmin && AssessmentCompletion::isCompletedBy($assessment->id, $user->id)) {
            return redirect('/admin/student-assessments')
                ->with('error', 'Ujian ini sudah Anda selesaikan dan tidak dapat diakses kembali.');
        }

        // Menggunakan relasi langsung (sudah terurut berdasarkan order_num)
        $questions = $assessment->questions;

        $submissions = AssessmentSubmission::where('user_id', $user->id)
            ->whereIn('assessment_question_id', $questions->pluck('id'))
            ->get()
            ->keyBy('assessment_question_id');

        return view('assessments.show', compact('assessment', 'questions', 'submissions'));
    }

    public function startTakingAssessment(Assessment $assessment){
        $completion = AssessmentCompletion::firstOrCreate(
            [
                'user_id' => auth()->id(),
                'assessment_id' => $assessment->id,
            ],
            [
                'started_at' => now(),
                'status' => AssessmentStatus::InProgress, // opsional, jika kolom status non-nullable
                'tab_switches' => 0,
            ]
        );

        // Jaga-jaga jika baris sudah ada tapi started_at masih kosong:
        if (! $completion->started_at) {
            $completion->update(['started_at' => now()]);
        }
    }

    /**
     * Mencatat percobaan putar audio / rekam suara per soal.
     */
    public function recordAttempt(AssessmentQuestion $question): JsonResponse
    {
        $user = auth()->user();

        if (AssessmentCompletion::isCompletedBy($question->assessment_id, $user->id)) {
            return response()->json([
                'allowed' => false,
                'message' => 'Ujian sudah dikumpulkan. Perubahan tidak diizinkan.',
            ], 403);
        }

        $submission = AssessmentSubmission::firstOrCreate(
            [
                'assessment_question_id' => $question->id,
                'user_id' => $user->id,
            ],
            [
                'attempts_used' => 0,
            ]
        );

        if ($submission->attempts_used >= $question->max_attempts) {
            return response()->json([
                'allowed' => false,
                'remaining' => 0,
                'message' => 'Batas percobaan untuk soal ini telah habis.',
            ], 403);
        }

        $submission->increment('attempts_used');

        return response()->json([
            'allowed' => true,
            'remaining' => max(0, $question->max_attempts - $submission->attempts_used),
        ]);
    }

    /**
     * Menyimpan pilihan ganda (listening) atau file rekaman (speaking).
     */
    public function submitAnswer(Request $request, AssessmentQuestion $question): JsonResponse
    {
        $user = auth()->user();

        if (AssessmentCompletion::isCompletedBy($question->assessment_id, $user->id)) {
            return response()->json([
                'message' => 'Ujian sudah dikumpulkan. Jawaban tidak dapat diubah.',
            ], 403);
        }

        if ($question->type === 'listening') {
            $validated = $request->validate([
                'selected_option' => 'required|string|max:10',
            ]);

            AssessmentSubmission::updateOrCreate(
                [
                    'assessment_question_id' => $question->id,
                    'user_id' => $user->id,
                ],
                [
                    'selected_option' => $validated['selected_option'],
                ]
            );

            return response()->json(['success' => true]);
        }

        if ($question->type === 'speaking') {
            $request->validate([
                'audio' => 'required|file|max:10240',
            ]);

            $path = $request->file('audio')->store('assessment-recordings', 'public');

            $submission = AssessmentSubmission::updateOrCreate(
                [
                    'assessment_question_id' => $question->id,
                    'user_id' => $user->id,
                ],
                [
                    'recording_path' => $path,
                ]
            );

            return response()->json([
                'success' => true,
                'recording_url' => $submission->recording_url,
            ]);
        }

        return response()->json(['message' => 'Tipe soal tidak valid.'], 422);
    }

    /**
     * Mengunci paket ujian secara permanen setelah siswa selesai atau melanggar batas pindah tab.
     */
    public function finish(Request $request, Assessment $assessment): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'sometimes|string',
            'tab_switches' => 'sometimes|integer|min:0',
        ]);

        AssessmentCompletion::updateOrCreate(
            [
                'assessment_id' => $assessment->id,
                'user_id' => auth()->id(),
            ],
            [
                'completed_at' => now(),
                'status' => AssessmentStatus::Completed,
                'tab_switches' => $validated['tab_switches'] ?? 0,
            ]
        );

        return response()->json([
            'success' => true,
            'redirect_url' => url('/admin/student-assessments'),
        ]);
    }

    
}