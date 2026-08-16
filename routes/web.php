<?php

// use App\Http\Controllers\WordController;
use Illuminate\Support\Facades\Route;

Route::livewire('/', 'pages::spelling-bee.participant-board'); 
Route::livewire('/bee/participant-smp', 'pages::spelling-bee.participant-smp'); 
Route::livewire('/bee/participant-smk', 'pages::spelling-bee.participant-smk'); 
Route::livewire('/bee/word-smk', 'pages::spelling-bee.word-smk'); 
Route::livewire('/exercise', 'pages::spelling-bee.spelling-exercise'); 




// Route::resource('/sb', WordController::class);
