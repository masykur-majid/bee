<?php

// use App\Http\Controllers\WordController;

use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\SpellingController;
use Filament\Http\Middleware\Authenticate;
use Illuminate\Support\Facades\Route;

Route::livewire('/', 'pages::spelling-bee.stage-display'); 
Route::livewire('/exercise', 'pages::spelling-bee.spelling-exercise'); 

Route::middleware([Authenticate::class])->group(function () {
    
    Route::livewire('/majeed', 'pages::spelling-bee.dashboard-admin')->name('bee.stage');

});





Route::get('/', [SpellingController::class, 'index'])->name('spelling.index');
Route::get('/api/words', [SpellingController::class, 'words'])->name('spelling.words');

// Rate-limited to 10 custom word submissions per minute per user/IP
Route::post('/api/words', [SpellingController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('spelling.store');


Route::get('/login', fn () => redirect()->route('filament.admin.auth.login'))->name('login');


Route::middleware(['auth'])->prefix('assessments')->name('assessments.')->group(function () {
    Route::get('/{assessment}', [AssessmentController::class, 'show'])->name('show');
    Route::post('/questions/{question}/attempt', [AssessmentController::class, 'recordAttempt'])->name('attempt');
    Route::post('/questions/{question}/submit', [AssessmentController::class, 'submitAnswer'])->name('submit');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/assessments/{assessment}', [AssessmentController::class, 'show'])
        ->name('assessments.show');

    Route::post('/assessments/questions/{question}/attempt', [AssessmentController::class, 'recordAttempt'])
        ->name('assessments.questions.attempt');

    Route::post('/assessments/questions/{question}/submit', [AssessmentController::class, 'submitAnswer'])
        ->name('assessments.questions.submit');

    // Endpoint baru untuk mengunci ujian
    Route::post('/assessments/{assessment}/finish', [AssessmentController::class, 'finish'])
        ->name('assessments.finish');
});

// Route::resource('/sb', WordController::class);
