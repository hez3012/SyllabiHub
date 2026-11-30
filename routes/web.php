<?php

use App\Http\Controllers\Auth\FrrsHandoffController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('home'))->name('home');

Route::get('/auth/frrs/redirect', [FrrsHandoffController::class, 'redirect'])->name('frrs.redirect');
Route::get('/auth/frrs/callback', [FrrsHandoffController::class, 'callback'])->name('frrs.callback');
Route::get('/auth/frrs/back', [FrrsHandoffController::class, 'back'])->name('frrs.back');

Route::get('/auth/frrs/complete', [FrrsHandoffController::class, 'complete'])
    ->middleware('frrs.context')
    ->name('frrs.complete');
