<?php

// use App\Http\Controllers\WordController;

use App\Http\Controllers\AssessmentAudioUploadController;
use App\Http\Controllers\SpellingController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Route::livewire('/', 'pages::spelling-bee.stage-display'); 
// Route::livewire('/exercise', 'pages::spelling-bee.spelling-exercise'); 

// Route::middleware([Authenticate::class])->group(function () {
    
//     Route::livewire('/majeed', 'pages::spelling-bee.dashboard-admin')->name('bee.stage');

// });

// Route::get('/', [SpellingController::class, 'index'])->name('spelling.index');
// Route::get('/api/words', [SpellingController::class, 'words'])->name('spelling.words');

// // Rate-limited to 10 custom word submissions per minute per user/IP
// Route::post('/api/words', [SpellingController::class, 'store'])
//     ->middleware('throttle:10,1')
//     ->name('spelling.store');

// Route::resource('/sb', WordController::class);

Route::get('/wordbench', function () {
    return view('wordbench.wordbench-ui');
})->name('wordbench');

Route::get('/api/words', [SpellingController::class, 'index']);
Route::get('/api/words', [SpellingController::class, 'words'])->name('spelling.words');

//
Route::get('/preview-halaman', function () {
    return view('filament.pages.gradebyquestion'); 
});

Route::middleware(['web', 'auth'])->group(function () {
    Route::post('/assessments/{assessment}/upload-audio', AssessmentAudioUploadController::class)
        ->name('assessment.upload-audio');
});

// // HANYA UNTUK LOAD TEST LOKAL — hapus setelah selesai
// if (app()->environment('local')) {
//     Route::get('/_loadtest/login/{email}', function (string $email) {
//         abort_unless(str_ends_with($email, '@example.test'), 403);

//         $user = \App\Models\User::where('email', $email)->firstOrFail();
//         auth()->login($user);
//         request()->session()->regenerate();

//         return response()->json([
//             'csrf'       => csrf_token(),
//             'upload_url' => route('assessment.upload-audio', request('assessment')),
//         ]);
//     });
// }


Route::get('/tes-svelte', function(){
    return Inertia::render('TestSvelte', [
        'namaSiswa' => 'majid',
        'waktuMenit' => 60,  
    ]);
});