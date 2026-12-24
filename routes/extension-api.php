<?php

use App\Http\Controllers\Api\ExtensionController;
use Illuminate\Support\Facades\Route;

/*
 | Browser-extension API (bearer token, JSON). Stateless: no session, no CSRF
 | (see bootstrap/app.php). Everything is scoped to the token owner's agency.
 */
Route::prefix('ext-api')->middleware(['throttle:60,1', 'ext-token'])->group(function () {
    Route::get('/ping', [ExtensionController::class, 'ping']);
    Route::post('/mofa-applications', [ExtensionController::class, 'importApplication']);
    Route::post('/mofa-applications/capture', [ExtensionController::class, 'capture']);
    Route::get('/mofa-applications/pending', [ExtensionController::class, 'pending']);
    Route::post('/mofa-applications/{id}/fill', [ExtensionController::class, 'fillApplication'])->whereNumber('id');
});
