<?php

use App\Http\Controllers\Payments\TwoC2PReturnController;
use App\Http\Controllers\Payments\TwoC2PWebhookController;
use Illuminate\Support\Facades\Route;

/*
 * Requests that 2C2P makes or triggers from its own site. They have no session
 * and so no CSRF token: the webhook is verified by its signature instead, and
 * the return route changes nothing.
 */
Route::prefix('payments/2c2p')->name('payments.twoc2p.')->group(function () {
    Route::post('webhook', TwoC2PWebhookController::class)->name('webhook');
    Route::match(['get', 'post'], 'return/{orderNumber}', TwoC2PReturnController::class)
        ->where('orderNumber', '[A-Z0-9-]+')
        ->name('return');
});
