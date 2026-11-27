<?php

// use App\Http\Controllers\WordController;

use App\Http\Controllers\SpellingController;
use Illuminate\Support\Facades\Route;

Route::livewire('/', 'pages::spelling-bee.stage-display'); 
Route::livewire('/exercise', 'pages::spelling-bee.spelling-exercise'); 
Route::livewire('/list', 'bee-participant-list-view-for-admin'); 
Route::livewire('/majeed', 'pages::spelling-bee.dashboard-admin'); 

Route::get('/', [SpellingController::class, 'index'])->name('spelling.index');
Route::get('/api/words', [SpellingController::class, 'words'])->name('spelling.words');

// Rate-limited to 10 custom word submissions per minute per user/IP
Route::post('/api/words', [SpellingController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('spelling.store');




// Route::resource('/sb', WordController::class);
