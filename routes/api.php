<?php

use App\Http\Controllers\Api\TokenController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::post('tokens', [TokenController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('tokens.store');

Route::middleware('auth:sanctum')->group(function () {
    Route::delete('tokens/current', [TokenController::class, 'destroy'])->name('tokens.destroy');

    Route::apiResource('users', UserController::class);
});
