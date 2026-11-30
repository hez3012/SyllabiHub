<?php

use App\Http\Controllers\Api\FrrsRevocationController;
use App\Http\Controllers\Api\LaunchAccessController;
use Illuminate\Support\Facades\Route;

Route::post('/frrs/revocations', FrrsRevocationController::class)->name('frrs.revocations');
Route::get('/syllabihub/launch-access', LaunchAccessController::class)->name('syllabihub.launch-access');
