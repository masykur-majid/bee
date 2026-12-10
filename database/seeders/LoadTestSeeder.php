<?php

namespace Database\Seeders;

use App\Models\AssessmentCompletion;
use App\Models\AssessmentSubmission;
use App\Models\User;
use Illuminate\Database\Seeder;

class LoadTestSeeder extends Seeder
{
    // public function run(): void
    // {
    //     $assessmentId = 7; // ganti dengan ID ujian dari Langkah 1

    //     for ($i = 1; $i <= 100; $i++) {
    //         $user = User::updateOrCreate(
    //             ['email' => "loadtest{$i}@example.test"],
    //             [
    //                 'name'     => "Siswa Uji {$i}",
    //                 'password' => bcrypt('password'),
    //             ]
    //         );

    //         AssessmentCompletion::updateOrCreate(
    //             ['assessment_id' => $assessmentId, 'user_id' => $user->id],
    //             ['status' => 'in_progress', 'started_at' => now(), 'tab_switches' => 0]
    //         );

    //         // Reset attempt supaya tes bisa diulang
    //         AssessmentSubmission::where('user_id', $user->id)->delete();
    //     }
    // }
}