<?php

namespace App\Models;

use App\Enums\AssessmentStatus;
use App\Models\Assessment;
use App\Models\AssessmentQuestion;
use App\Models\AssessmentSubmission;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

#[Guarded('id')]
class AssessmentCompletion extends Model
{
    protected $casts = [
        'started_at'    => 'datetime',
        'completed_at'  => 'datetime',
        'tab_switches'  => 'integer',
        'section_plays' => 'array',
        'final_score'   => 'decimal:2',
    ]; 

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Helper praktis untuk mengecek apakah user sudah menyelesaikan kuis tertentu.
     */
    public static function isCompletedBy(int $assessmentId, int $userId): bool
    {
        return static::where('assessment_id', $assessmentId)
            ->where('user_id', $userId)
            ->whereNotNull('completed_at')
            ->exists();
    }

    public function getSectionPlaysCount(int $sectionId): int
    {
        return (int) (($this->section_plays ?? [])[(string) $sectionId] ?? 0);
    }

    public function incrementSectionPlay(int $sectionId, ?int $maxPlays = null): array
    {
        $plays =$this->section_plays ?? [];
        $key = (string)$sectionId;
        $current = (int) ($plays[$key] ?? 0);

        if ($maxPlays !== null && $current >=$maxPlays) {
            return [
                'allowed' => false,
                'used'    => $current,
            ];
        }

        $plays[$key] =$current + 1;
        $this->update(['section_plays' =>$plays]);

        return [
            'allowed' => true,
            'used'    => $plays[$key],
        ];
    }

    public function resetForStudent(bool $deleteSession = true): void
    {
       DB::transaction(function () use ($deleteSession) {
            $questionIds = AssessmentQuestion::where('assessment_id', $this->assessment_id)
                ->pluck('id');

            $submissions = AssessmentSubmission::where('user_id', $this->user_id)
                ->whereIn('assessment_question_id', $questionIds)
                ->get();

            foreach ($submissions as $submission) {
                if ($submission->recording_path && Storage::disk('public')->exists($submission->recording_path)) {
                    Storage::disk('public')->delete($submission->recording_path);
                }
            }

            AssessmentSubmission::where('user_id', $this->user_id)
                ->whereIn('assessment_question_id', $questionIds)
                ->delete();

            if ($deleteSession) {
                $this->delete();
            } else {
                $this->update([
                    'status'        => 'in_progress',
                    'started_at'    => now(),
                    'completed_at'  => null,
                    'tab_switches'  => 0,
                    'section_plays' => [],
                    'final_score'   => null,
                ]);
            }
        });
    }

    /**
     * 1. Re-open Access: Buka kembali akses ujian dengan melanjutkan sisa waktu yang tersisa.
     *    Jawaban & skor lama tetap dipertahankan; jatah putar audio section aktif di-reset.
     */
    public function reopenAccess(): void
    {
        $this->resetActiveSectionPlays();

        // Hitung durasi yang sudah terpakai sebelum siswa submit (dalam detik)
        $elapsedSeconds = 0;
        if ($this->started_at && $this->completed_at && $this->completed_at->greaterThan($this->started_at)) {
            $elapsedSeconds = (int) $this->started_at->diffInSeconds($this->completed_at);
        }

        // Geser started_at ke (sekarang - durasi terpakai) agar sisa timer tetap utuh
        $adjustedStartedAt = $elapsedSeconds > 0
            ? now()->subSeconds($elapsedSeconds)
            : ($this->started_at ?? now());

        $this->update([
            'status'       => 'in_progress',
            'started_at'   => $adjustedStartedAt,
            'completed_at' => null,
            'final_score'  => null,
        ]);
    }

    /**
     * 2. Reset & Open: Buka kembali akses ujian dengan timer penuh dari awal.
     *    Jawaban & skor lama tetap dipertahankan; jatah putar audio section aktif di-reset.
     */
    public function resetAndOpen(): void
    {
        $this->resetActiveSectionPlays();

        

        $this->update([
            'status'       => 'in_progress',
            'started_at'   => null,
            'completed_at' => null,
            'final_score'  => null,
            'tab_switches' => 2,
        ]);
    }

    /**
     * Helper internal: Hapus riwayat putar audio khusus untuk section yang memiliki soal aktif (susulan).
     */
    protected function resetActiveSectionPlays(): void
    {
        $activeSectionIds = AssessmentQuestion::where('assessment_id', $this->assessment_id)
            ->where('is_active', true)
            ->whereNotNull('assessment_section_id')
            ->pluck('assessment_section_id')
            ->unique()
            ->map(fn ($id) => (string) $id)
            ->all();

        $sectionPlays = $this->section_plays ?? [];
        foreach ($activeSectionIds as $sectionId) {
            unset($sectionPlays[$sectionId]);
        }

        $this->section_plays = $sectionPlays;
    }

    public function getRemainingSecondsAttribute(): ?int
    {
        $durationMinutes = $this->assessment?->duration_minutes;

        if (! $durationMinutes || ! $this->started_at) {
            return null; // Tanpa batas waktu atau belum mulai
        }

        $totalSeconds = (int) $durationMinutes * 60;
        $endPoint = $this->completed_at ?? now();
        $elapsedSeconds = (int) $this->started_at->diffInSeconds($endPoint, false);

        return max(0, $totalSeconds - max(0, $elapsedSeconds));
    }


    // reset question attempt in bulk action
    public static function resetQuestionAttemptsBulk(Collection $records, string $resetMode = 'attempts_only'): int
    {
        if ($records->isEmpty()){
            return 0;
        }

        DB::transaction(function() use ($records, $resetMode){
            //ambil semua ID
            $assessmentIds = $records->pluck('assessment_id')->unique();
            $questionIds = AssessmentQuestion::whereIn('assessment_id', $assessmentIds)->pluck('id');

            //ambil semua ID siswa yang dicentang
            $userIds = $records->pluck('user_id')->unique();

            $query = AssessmentSubmission::whereIn('user_id', $userIds)
                        ->whereIn('assessment_question_id', $questionIds);
            
            if($resetMode === 'delete_answers'){
                $submissions = $query->get();
                foreach($submissions as $submission){
                    if($submission->recording_path && Storage::disk('public')->exists($submission->recording_path)){
                        Storage::disk('public')->delete($submission->recording_path);
                    }
                    $query->delete();
                }
            }
            elseif($resetMode === 'delete_recording'){
                $submissions = (clone $query)->whereNotNull('recording_path')->get();
                foreach($submissions as $submission){
                    if(Storage::disk('public')->exists($submission->recording_path)){
                        Storage::disk('public')->delete($submission->recording_path);
                    }
                    $query->update([
                        'recording_path' => null,
                        'attempts_used' => 0,
                    ]);
                }
            }
            else{
                $query->update([
                    'attempts_used' => 0,
                ]);
            }
        });

        return $records->count();
    }
}