<?php

use App\Http\Controllers\Api\FrrsRevocationController;
use App\Http\Controllers\Api\LaunchAccessController;
use Illuminate\Support\Facades\Route;

Route::post('/frrs/revocations', [FrrsRevocationController::class, 'store'])
    ->name('frrs.revocations.store');

Route::get('/syllabihub/launch-access', [LaunchAccessController::class, 'show'])
    ->name('syllabihub.launch-access');
