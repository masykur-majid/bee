<?php

use App\Models\Assessment;
use App\Models\AssessmentCompletion;
use App\Models\AssessmentQuestion;
use App\Models\AssessmentSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Storage palsu: file tidak benar-benar ditulis ke folder storage Bapak
    Storage::fake('public');

    $this->user = User::factory()->create();

    // Sesuaikan kolom-kolom ini dengan migrasi tabel Bapak
    $this->assessment = Assessment::forceCreate([
        'title'            => 'Tes Speaking',
        'duration_minutes' => 60,
    ]);

    $this->question = AssessmentQuestion::forceCreate([
        'assessment_id' => $this->assessment->id,
        'type'          => 'speaking',
        'prompt'        => 'Introduce yourself.',
        'is_active'     => true,
        'max_attempts'  => 3,
        'max_score'     => 10,
        'order_num'     => 1,
    ]);

    $this->completion = AssessmentCompletion::forceCreate([
        'assessment_id' => $this->assessment->id,
        'user_id'       => $this->user->id,
        'status'        => 'in_progress',
        'started_at'    => now(),
        'tab_switches'  => 0,
    ]);
});

function kirimRekaman($test)
{
    return $test->actingAs($test->user)->postJson(
        route('assessment.upload-audio', $test->assessment),
        [
            'question_id' => $test->question->id,
            'audio'       => UploadedFile::fake()->create('rekaman.webm', 120, 'audio/webm'),
        ]
    );
}

it('menyimpan rekaman pertama', function () {
    kirimRekaman($this)
        ->assertOk()
        ->assertJson(['attempts_used' => 1]);

    $submission = AssessmentSubmission::first();

    expect($submission->attempts_used)->toEqual(1);
    Storage::disk('public')->assertExists($submission->recording_path);
});

it('mengganti rekaman lama dan menghapus file lamanya', function () {
    kirimRekaman($this)->assertOk();
    $pathLama = AssessmentSubmission::first()->recording_path;

    kirimRekaman($this)->assertOk();
    $submission = AssessmentSubmission::first();

    expect($submission->recording_path)->not->toBe($pathLama);
    expect($submission->attempts_used)->toEqual(2);
    Storage::disk('public')->assertMissing($pathLama);
    Storage::disk('public')->assertExists($submission->recording_path);
});

it('menolak rekaman setelah kesempatan habis tanpa meninggalkan file sampah', function () {
    kirimRekaman($this)->assertOk();
    kirimRekaman($this)->assertOk();
    kirimRekaman($this)->assertOk();

    kirimRekaman($this)->assertStatus(422);

    expect(AssessmentSubmission::first()->attempts_used)->toEqual(3);
    expect(Storage::disk('public')->allFiles())->toHaveCount(1);
});

it('tidak membuat baris submission dobel', function () {
    kirimRekaman($this)->assertOk();
    kirimRekaman($this)->assertOk();

    expect(AssessmentSubmission::count())->toBe(1);
});

it('menolak upload jika ujian sudah selesai', function () {
    $this->completion->update(['status' => 'completed']);

    kirimRekaman($this)->assertForbidden();

    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});

it('menolak upload untuk soal yang tidak aktif', function () {
    $this->question->update(['is_active' => false]);

    kirimRekaman($this)->assertNotFound();
});