<?php

// use App\Http\Controllers\WordController;
use Illuminate\Support\Facades\Route;

Route::livewire('/', 'pages::spelling-bee.welcome'); 
Route::livewire('/bee/participant-smp', 'pages::spelling-bee.participant-smp'); 
Route::livewire('/bee/participant-smk', 'pages::spelling-bee.participant-smk'); 
Route::livewire('/bee/word-smk', 'pages::spelling-bee.word-smk'); 
Route::livewire('/bee/word-smp', 'pages::spelling-bee.word-smp'); 



// Route::resource('/sb', WordController::class);
