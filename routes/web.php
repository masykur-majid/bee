<?php

// use App\Http\Controllers\WordController;

use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\SpellingController;
use Filament\Http\Middleware\Authenticate;
use Illuminate\Support\Facades\Route;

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